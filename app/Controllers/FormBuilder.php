<?php

namespace App\Controllers;

use App\Models\DeviceModel;
use App\Models\ProcessModel;
use App\Models\FormRevisionModel;
use App\Models\FormParameterModel;
use App\Models\LogActivityModel;

class FormBuilder extends BaseController
{
    protected $deviceModel;
    protected $processModel;
    protected $formRevModel;
    protected $formParamModel;
    protected $logActivityModel;
    protected static bool $schemaChecked = false;
    protected array $allocatedParNums = [];

    public function __construct()
    {
        // 1. Inisialisasi Model terlebih dahulu agar tidak pernah bernilai null
        $this->deviceModel      = new DeviceModel();
        $this->processModel     = new ProcessModel();
        $this->formRevModel     = new FormRevisionModel();
        $this->formParamModel   = new FormParameterModel();
        $this->logActivityModel = new LogActivityModel();

        // Pastikan kolom skema terbaru (seperti is_required) tersedia otomatis tanpa perlu migrate manual
        $this->ensureSchemaColumns();

        // 2. Pengecekan hak akses URL
        $uri   = service('uri');
        $seg1  = strtolower($uri->getTotalSegments() >= 1 ? (string)$uri->getSegment(1) : '');
        $seg2  = strtolower($uri->getTotalSegments() >= 2 ? (string)$uri->getSegment(2) : '');

        $isDirectFormBuilderRoute = ($seg1 === 'form-builder' || $seg1 === 'formbuilder');
        $isRenderInput            = ($seg2 === 'render-input');
        $isPublicDocsRoute        = ($seg2 === 'blueprint-studio' || $seg1 === 'documentation' || $seg1 === 'docs');

        if ($isDirectFormBuilderRoute && !$isRenderInput && !$isPublicDocsRoute && !session()->get('isadmin')) {
            $req = service('request');
            if ($req->isAJAX()) {
                header('Content-Type: application/json; charset=UTF-8', true, 401);
                echo json_encode([
                    'status'   => 'unauthorized',
                    'message'  => 'Sesi Admin telah berakhir atau akses ditolak. Silakan login kembali.',
                    'redirect' => base_url('login')
                ]);
                exit;
            }
            echo "<script>alert('Akses Ditolak! Khusus Admin/QC.'); window.location.href='" . base_url('home') . "';</script>";
            exit;
        }
    }

    /**
     * Auto-check & auto-add kolom baru (is_required) pada tabel form_parameters
     * agar server produksi tetap kompatibel saat git pull meskipun belum menjalankan spark migrate.
     */
    private function ensureSchemaColumns(): void
    {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;

        try {
            $db = \Config\Database::connect();
            $schemaChanged = false;
            if ($db->tableExists('form_parameters')) {
                if (!$db->fieldExists('is_required', 'form_parameters')) {
                    $db->query('ALTER TABLE `form_parameters` ADD COLUMN `is_required` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_readonly`');
                    $schemaChanged = true;
                }
                if (!$db->fieldExists('shift_rule', 'form_parameters')) {
                    $db->query("ALTER TABLE `form_parameters` ADD COLUMN `shift_rule` VARCHAR(30) NOT NULL DEFAULT 'all' AFTER `is_required`");
                    $schemaChanged = true;
                }
                if (!$db->fieldExists('matrix_config', 'form_parameters')) {
                    $db->query("ALTER TABLE `form_parameters` ADD COLUMN `matrix_config` LONGTEXT NULL DEFAULT NULL AFTER `shift_rule`");
                    $schemaChanged = true;
                }
            }
            if ($db->tableExists('form_revisions') && !$db->fieldExists('preset_config', 'form_revisions')) {
                $db->query('ALTER TABLE `form_revisions` ADD COLUMN `preset_config` LONGTEXT NULL DEFAULT NULL AFTER `catatan_sop`');
                $schemaChanged = true;
            }
            if ($db->tableExists('form_revisions') && !$db->fieldExists('model_std_targets', 'form_revisions')) {
                $db->query('ALTER TABLE `form_revisions` ADD COLUMN `model_std_targets` LONGTEXT NULL DEFAULT NULL AFTER `preset_config`');
                $schemaChanged = true;
            }
            if ($schemaChanged) {
                $db->resetDataCache();
            }
        } catch (\Throwable $e) {
            log_message('error', 'FormBuilder ensureSchemaColumns error: ' . $e->getMessage());
        }
    }

    /**
     * Aturan batas & kolom sistem terproteksi untuk tiap kategori form.
     * Mode UNLIMITED aktif via Hybrid Native + JSON Overflow (`extra_params`):
     * par001..native_max disimpan di kolom native tabel, selebihnya (par047+, dst.) di extra_params JSON.
     */
    private function getParSlotRules(string $kategori): array
    {
        $kat = strtolower(trim($kategori));
        if ($kat === 'production') {
            // par001 = nomor blok sampel, par008 = Time IN, par009 = Time OUT, par044 = status approval, par045 = status Start/Complete
            $reserved  = [1, 8, 9, 44, 45];
            $nativeMax = 43;
        } elseif ($kat === 'foregoing') {
            // par000 = nomor blok sampel, par001..par042 native, par043+ via extra_params JSON
            $reserved  = [];
            $nativeMax = 42;
        } else {
            // startup & startup_horizontal: par001..par046 native, par047+ via extra_params JSON
            $reserved  = [];
            $nativeMax = 46;
        }

        // Batas atas virtual sangat besar (9999) agar benar-benar tak terbatas untuk seluruh kebutuhan checksheet
        $maxNum = 9999;

        return [
            'kategori'      => $kat,
            'unlimited'     => true,
            'native_max'    => $nativeMax,
            'max_num'       => $maxNum,
            'reserved_nums' => $reserved,
            'max_slots'     => $maxNum - count($reserved),
        ];
    }

    /**
     * Hitung ringkasan pemakaian slot parXXX pada suatu revisi (mendukung Unlimited Native + Overflow).
     */
    private function computeSlotStats(int $revisionId, string $kategori, ?array $rawParams = null): array
    {
        $rules = $this->getParSlotRules($kategori);
        if ($rawParams === null) {
            $rawParams = $this->formParamModel->where('revision_id', $revisionId)->findAll();
        }

        $usedBaseNums  = [];
        $overflowCount = 0;
        foreach ($rawParams as $p) {
            if (!empty($p['kolom_db']) && preg_match('/^par(\d+)/i', trim((string)$p['kolom_db']), $m)) {
                $num = (int)$m[1];
                if ($num >= 1 && !in_array($num, $rules['reserved_nums'], true)) {
                    if (!isset($usedBaseNums[$num]) && $num > $rules['native_max']) {
                        $overflowCount++;
                    }
                    $usedBaseNums[$num] = true;
                }
            }
        }

        $usedCount = count($usedBaseNums);

        return [
            'unlimited'      => true,
            'used_slots'     => $usedCount,
            'native_max'     => $rules['native_max'],
            'overflow_count' => $overflowCount,
            'max_slots'      => '∞',
            'remaining'      => 9999,
            'max_par_label'  => 'Unlimited (par001–par' . str_pad((string)$rules['native_max'], 3, '0', STR_PAD_LEFT) . ' Native + JSON)',
            'reserved_label' => !empty($rules['reserved_nums'])
                ? implode(', ', array_map(fn($n) => 'par' . str_pad((string)$n, 3, '0', STR_PAD_LEFT), $rules['reserved_nums']))
                : '-',
        ];
    }

    public function index()
    {
        $data = [
            'title'   => 'Form Builder & Revision',
            'devices' => $this->deviceModel->findAll()
        ];
        return view('form_builder', $data);
    }

    public function getProcesses()
    {
        $deviceCode = $this->request->getGet('device_code');
        $type       = $this->request->getGet('type');
        // Baik startup menurun maupun startup mendatar sama-sama mengambil daftar proses bertipe 'startup'
        $dbType     = ($type === 'startup_horizontal') ? 'startup' : $type;
        $processes  = $this->processModel->getAll($deviceCode, $dbType);

        // Jika user memilih tipe startup menurun vs mendatar, filter agar daftarnya berbeda sesuai jenis layoutnya
        if ($type === 'startup' || $type === 'startup_horizontal') {
            $isWantHorizontal = ($type === 'startup_horizontal');
            $filtered = [];

            foreach ($processes as $proc) {
                $procCode     = $proc['process_code'] ?? '';
                $isHorizontal = $this->isStartupProcessHorizontal($procCode, (string)$deviceCode);

                if ($isWantHorizontal && $isHorizontal) {
                    $filtered[] = $proc;
                } elseif (!$isWantHorizontal && !$isHorizontal) {
                    $filtered[] = $proc;
                }
            }

            $processes = array_values($filtered);
        }

        return $this->response->setJSON($processes);
    }

    // 3. AJAX Load Form & Parameter
    public function loadForm()
    {
        $processCode    = trim((string)$this->request->getPost('process'));
        $selectedType   = trim((string)$this->request->getPost('doc_type'));
        $forceReparse   = $this->request->getPost('reparse');
        $switchLayout   = trim((string)$this->request->getPost('switch_layout'));
        $requestedRevId = (int)$this->request->getPost('revision_id');

        if (!$processCode) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Pilih proses terlebih dahulu!']);
        }

        if (!empty($selectedType) && in_array($selectedType, ['startup', 'startup_horizontal', 'production', 'foregoing'])) {
            $detectedKategori = $selectedType;
        } else {
            $parts = explode('-', strtolower($processCode));
            $typeKode = $parts[1] ?? 'p';
            $detectedKategori = ($typeKode === 's') ? 'startup' : (($typeKode === 'f') ? 'foregoing' : 'production');
        }

        $revisionsList = $this->formRevModel->where('process_code', $processCode)->orderBy('id', 'DESC')->findAll();

        if (empty($revisionsList)) {
            $procRow = $this->processModel->where('process_code', $processCode)->first();
            if (!$procRow) {
                return $this->response->setStatusCode(404)->setJSON([
                    'status'  => 'error',
                    'message' => "Proses '{$processCode}' tidak terdaftar pada tabel master proses."
                ]);
            }
            $revCode = $procRow['revisi'] ?? '0';
            $this->formRevModel->protect(false)->insert([
                'process_code'  => $processCode,
                'revisi'        => $revCode,
                'kategori_form' => $detectedKategori,
                'created_at'    => date('Y-m-d H:i:s')
            ]);
            $revisionId    = (int)$this->formRevModel->getInsertID();
            $revision      = $this->formRevModel->find($revisionId);
            $revisionsList = [$revision];
        } else {
            $revision = $revisionsList[0];
            if ($requestedRevId > 0) {
                foreach ($revisionsList as $revCandidate) {
                    if ((int)$revCandidate['id'] === $requestedRevId) {
                        $revision = $revCandidate;
                        break;
                    }
                }
            }
            $revisionId = (int)$revision['id'];
        }

        $latestRevision   = $revisionsList[0];
        $isLatestRevision = ((int)$revisionId === (int)$latestRevision['id']);

        if ($isLatestRevision || $switchLayout === 'true') {
            // Jika user secara eksplisit mengganti tipe layout (misal dari Startup Menurun <-> Startup Mendatar)
            if ($switchLayout === 'true' && in_array($detectedKategori, ['startup', 'startup_horizontal'])) {
                $this->formRevModel->protect(false)->update($revisionId, ['kategori_form' => $detectedKategori]);
                $revision['kategori_form'] = $detectedKategori;
            } elseif (!empty($revision['kategori_form']) && in_array($revision['kategori_form'], ['startup', 'startup_horizontal']) && in_array($detectedKategori, ['startup', 'startup_horizontal'])) {
                // Pertahankan kategori startup/startup_horizontal yang sudah tersimpan di DB
                $detectedKategori = $revision['kategori_form'];
            } elseif (($revision['kategori_form'] ?? '') !== $detectedKategori) {
                $this->formRevModel->protect(false)->update($revisionId, ['kategori_form' => $detectedKategori]);
                $revision['kategori_form'] = $detectedKategori;
            }
        } elseif (!empty($revision['kategori_form'])) {
            $detectedKategori = $revision['kategori_form'];
        }

        $rawParams = $this->formParamModel->where('revision_id', $revisionId)->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();

        $isLegacyFlat = false;
        $hasAnyParent = false;
        foreach ($rawParams as $rp) {
            if (!empty($rp['parent_id'])) $hasAnyParent = true;
            if (
                preg_match('/^(Input\s+)?PAR\d+[a-z]?$/i', trim($rp['nama_parameter'])) ||
                strpos($rp['nama_parameter'], 'COL_') === 0 ||
                $rp['nama_parameter'] === 'Elemen Kosong'
            ) {
                $isLegacyFlat = true;
            }
        }
        if (!$hasAnyParent && count($rawParams) > 1) {
            $isLegacyFlat = true;
        }

        if (empty($rawParams) || $isLegacyFlat || $forceReparse === 'true') {
            $this->parseSingleProcess($processCode, $revisionId, $detectedKategori);
            $revision = $this->formRevModel->find($revisionId);
            $detectedKategori = $revision['kategori_form'] ?? $detectedKategori;
            $rawParams = $this->formParamModel->where('revision_id', $revisionId)->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();

            if ($forceReparse === 'true') {
                $this->catatLog('RESYNC HTML', "Menarik ulang (reset) struktur form dari file HTML asli pada Revisi {$revision['revisi']}", $processCode);
            }
        }

        $treeParams = $this->buildTree($rawParams);
        if (empty($treeParams) && !empty($rawParams)) {
            foreach ($rawParams as &$rp) {
                $rp['children'] = [];
            }
            $treeParams = $rawParams;
        }

        $maxTableDepth = 0;
        foreach ($treeParams as $node) {
            $d = $this->calculateDepth($node);
            if ($d > $maxTableDepth) $maxTableDepth = $d;
        }

        $slotStats = $this->computeSlotStats($revisionId, $detectedKategori, $rawParams);

        // Ambil daftar proses lain pada device yang sama untuk dropdown "Lampirkan Proses Pasangan" (Multi-Halaman)
        $deviceProcesses = [];
        try {
            $curProcRow = $this->processModel->where('process_code', $processCode)->first();
            $curDevCode = trim((string)($curProcRow['device'] ?? (explode('-', $processCode)[0] ?? '')));
            $curDocNo   = trim((string)($curProcRow['docno'] ?? ''));
            $normalizeDocBase = static function (string $d): string {
                $parts = explode('-', strtoupper(trim($d)));
                if (count($parts) >= 4 && ctype_digit(end($parts))) {
                    array_pop($parts);
                }
                return implode('-', $parts);
            };
            $curDocBase = $curDocNo !== '' ? $normalizeDocBase($curDocNo) : '';

            if ($curDevCode !== '') {
                $sibRows = \Config\Database::connect()->table('proses')
                    ->select('process_code, name, docno, type')
                    ->where('device', $curDevCode)
                    ->orderBy('process_code', 'ASC')
                    ->get()
                    ->getResultArray();

                foreach ($sibRows as $sr) {
                    $sCode = trim((string)($sr['process_code'] ?? ''));
                    if ($sCode === '' || strcasecmp($sCode, $processCode) === 0) {
                        continue;
                    }
                    $sType = strtolower(trim((string)($sr['type'] ?? '')));
                    if (!in_array($sType, ['production', 'foregoing', 'startup'], true)) {
                        $sType = \App\Libraries\StartupHistoryConfig::inferDocTypeFromProcessCode($sCode);
                    }
                    $sDocNo   = trim((string)($sr['docno'] ?? ''));
                    $sameDoc  = ($curDocBase !== '' && $sDocNo !== '' && $normalizeDocBase($sDocNo) === $curDocBase);
                    $deviceProcesses[] = [
                        'process_code' => $sCode,
                        'name'         => trim((string)($sr['name'] ?? $sCode)),
                        'docno'        => $sDocNo,
                        'doc_type'     => $sType,
                        'same_docno'   => $sameDoc,
                    ];
                }
                usort($deviceProcesses, static function (array $a, array $b): int {
                    if ($a['same_docno'] !== $b['same_docno']) {
                        return $a['same_docno'] ? -1 : 1;
                    }
                    $ord = ['production' => 1, 'foregoing' => 2, 'startup' => 3];
                    $oa  = $ord[$a['doc_type']] ?? 9;
                    $ob  = $ord[$b['doc_type']] ?? 9;
                    if ($oa !== $ob) return $oa <=> $ob;
                    return strcmp($a['process_code'], $b['process_code']);
                });
            }
        } catch (\Throwable $e) {
            $deviceProcesses = [];
        }

        $data = [
            'process_code'     => $processCode,
            'revision'         => $revision,
            'latestRevision'   => $latestRevision,
            'isLatestRevision' => $isLatestRevision,
            'revisionsList'    => $revisionsList,
            'slotStats'        => $slotStats,
            'kategori_form'    => $detectedKategori,
            'treeParams'       => $treeParams,
            'maxTableDepth'    => max(1, $maxTableDepth)
        ];

        $htmlUtuh = view('form_builder_visual', $data);
        return $this->response->setJSON([
            'status'             => 'success',
            'html'               => $htmlUtuh,
            'revision'           => $revision,
            'revisions_list'     => $revisionsList,
            'is_latest_revision' => $isLatestRevision,
            'slot_stats'         => $slotStats,
            'params_list'        => $rawParams,
            'tree_params'        => $treeParams,
            'device_processes'   => $deviceProcesses,
        ]);
    }

    // 4. AJAX Save Tree (Simpan Rekursif Tanpa Batas Tingkat: Bapak -> Anak -> Cucu -> dst.)
    public function saveTreeParameter()
    {
        $revisionId      = (int)$this->request->getPost('revision_id');
        $rootParentRaw   = $this->request->getPost('root_parent_id');
        $rootParent      = ($rootParentRaw !== null && $rootParentRaw !== '') ? (int)$rootParentRaw : null;
        $rootTableIdxRaw = trim((string)($this->request->getPost('root_table_index') ?? ''));
        $treeJson        = $this->request->getPost('tree_json');

        if (!$revisionId || empty($treeJson)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Data parameter tidak lengkap!']);
        }

        $treeData = json_decode($treeJson, true);
        if (!is_array($treeData)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Format struktur parameter tidak valid!']);
        }

        $revRow = $this->formRevModel->find($revisionId);
        if (!$revRow) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Dokumen revisi tidak ditemukan!']);
        }

        // Ambil daftar seluruh parameter pada revisi ini untuk pemetaan table_index & deteksi matriks per tabel
        $allExisting   = $this->formParamModel->where('revision_id', $revisionId)->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
        $katForm       = strtolower(trim((string)($revRow['kategori_form'] ?? 'production')));
        $existingById  = [];
        $maxTblIdx     = 1;
        foreach ($allExisting as $exRow) {
            $existingById[(int)$exRow['id']] = $exRow;
            $tEx = !empty($exRow['table_index']) ? (int)$exRow['table_index'] : 1;
            if ($tEx > $maxTblIdx) {
                $maxTblIdx = $tEx;
            }
        }

        // Jika ini adalah Edit pada node yang sudah ada, kumpulkan seluruh ID lama di bawah subtree (termasuk sel posisi_grid)
        $editingNodeId        = !empty($treeData['id']) ? (int)$treeData['id'] : 0;
        $oldTblIdx            = 0;
        $oldSubtreeAllIds     = [];
        $oldSubtreeGridRows   = [];
        $oldSubtreeGridHeader = '';
        $oldSubtreeHasSuffix  = false;
        if ($editingNodeId > 0 && isset($existingById[$editingNodeId])) {
            $oldTblIdx = !empty($existingById[$editingNodeId]['table_index']) ? (int)$existingById[$editingNodeId]['table_index'] : 1;
            $this->collectSubtreeNonGridIds($editingNodeId, $allExisting, $oldSubtreeAllIds, true);
            foreach ($oldSubtreeAllIds as $oldId) {
                $exItem = $existingById[$oldId] ?? null;
                if ($exItem && !empty($exItem['posisi_grid'])) {
                    if (!in_array($exItem['posisi_grid'], $oldSubtreeGridRows, true)) {
                        $oldSubtreeGridRows[] = $exItem['posisi_grid'];
                    }
                    if ($oldSubtreeGridHeader === '' && !empty($exItem['standar_nilai'])) {
                        $oldSubtreeGridHeader = trim((string)$exItem['standar_nilai']);
                    }
                    if (!empty($exItem['kolom_db']) && preg_match('/^par\d+[a-z]$/i', (string)$exItem['kolom_db'])) {
                        $oldSubtreeHasSuffix = true;
                    }
                }
            }
        }

        // Proteksi anti-siklus: jangan biarkan induk baru adalah node ini sendiri atau keturunannya
        if ($rootParent && $editingNodeId > 0 && in_array($rootParent, $oldSubtreeAllIds, true)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Induk tujuan tidak valid karena merupakan bagian dari parameter ini sendiri!'
            ]);
        }

        // Tentukan table_index tujuan (Prioritas: induk baru -> dropdown lokasi tabel -> payload tree -> table_index lama -> 1)
        $isCreatingNewTable = false;
        $targetTblIdx       = 0;
        if ($rootParent && isset($existingById[$rootParent])) {
            $targetTblIdx = !empty($existingById[$rootParent]['table_index']) ? (int)$existingById[$rootParent]['table_index'] : 1;
        } elseif ($rootTableIdxRaw === '__NEW__' && $katForm !== 'startup') {
            $targetTblIdx       = $maxTblIdx + 1;
            $isCreatingNewTable = true;
        } elseif ($rootTableIdxRaw !== '' && is_numeric($rootTableIdxRaw) && (int)$rootTableIdxRaw > 0 && $katForm !== 'startup') {
            $targetTblIdx = (int)$rootTableIdxRaw;
        } elseif (!empty($treeData['table_index'])) {
            $targetTblIdx = (int)$treeData['table_index'];
        } elseif ($oldTblIdx > 0) {
            $targetTblIdx = $oldTblIdx;
        }
        if ($targetTblIdx <= 0 || $katForm === 'startup') {
            $targetTblIdx = 1;
        }

        // Ambil daftar baris matriks KHUSUS untuk table_index tujuan
        $gridRows        = [];
        $gridHeaderLabel = '';
        $hasSuffixMode   = false;
        if ($katForm !== 'startup') {
            if ($isCreatingNewTable) {
                // Jika memindahkan parameter ke tabel baru, pertahankan struktur matriks miliknya sendiri jika ada
                $gridRows        = $oldSubtreeGridRows;
                $gridHeaderLabel = $oldSubtreeGridHeader;
                $hasSuffixMode   = $oldSubtreeHasSuffix;
            } else {
                $isMovingAcrossTable = ($editingNodeId > 0 && $oldTblIdx > 0 && $oldTblIdx !== $targetTblIdx);
                foreach ($allExisting as $ex) {
                    $exId     = (int)$ex['id'];
                    $exTblIdx = !empty($ex['table_index']) ? (int)$ex['table_index'] : 1;
                    if ($exTblIdx !== $targetTblIdx) {
                        continue;
                    }
                    if ($isMovingAcrossTable && in_array($exId, $oldSubtreeAllIds, true)) {
                        continue;
                    }
                    if (!empty($ex['posisi_grid'])) {
                        if (!in_array($ex['posisi_grid'], $gridRows, true)) {
                            $gridRows[] = $ex['posisi_grid'];
                        }
                        if ($gridHeaderLabel === '' && !empty($ex['standar_nilai'])) {
                            $gridHeaderLabel = trim((string)$ex['standar_nilai']);
                        }
                        if (!empty($ex['kolom_db']) && preg_match('/^par\d+[a-z]$/i', (string)$ex['kolom_db'])) {
                            $hasSuffixMode = true;
                        }
                    }
                }
            }
        }

        // Cek apakah payload menyertakan pengaturan eksplisit row_mode ('single' / 'multi')
        $hasExplicitRowModeFn = function (array $n) use (&$hasExplicitRowModeFn): bool {
            if (!empty($n['row_mode']) && in_array($n['row_mode'], ['single', 'multi'], true)) {
                return true;
            }
            if (!empty($n['children']) && is_array($n['children'])) {
                foreach ($n['children'] as $chCheck) {
                    if (is_array($chCheck) && $hasExplicitRowModeFn($chCheck)) {
                        return true;
                    }
                }
            }
            return false;
        };
        $treeHasExplicitRowMode = $hasExplicitRowModeFn($treeData);

        // Jika ini adalah Edit pada node yang sudah ada, kumpulkan ID lama yang harus dibersihkan bila dihapus/dikonversi
        // (termasuk sel posisi_grid jika Sub-Matriks Startup, pindah ke tabel Mendatar, atau memakai mode per-parameter eksplisit)
        $keptIds       = [];
        $oldSubtreeIds = [];
        $movedMatrixToHorizontal = ($editingNodeId > 0 && !empty($oldSubtreeGridRows) && empty($gridRows));
        $convertedToStaticHeader = ($editingNodeId > 0 && !empty($oldSubtreeGridRows) && ($treeData['jenis_elemen'] ?? 'input') === 'header' && empty($treeData['children']));
        if ($editingNodeId > 0) {
            $includeGridChildren = ($katForm === 'startup' || !empty($treeData['matrix_config']) || $movedMatrixToHorizontal || $treeHasExplicitRowMode || $convertedToStaticHeader);
            $this->collectSubtreeNonGridIds($editingNodeId, $allExisting, $oldSubtreeIds, $includeGridChildren);
        }

        // Validasi anti-bentrok & proteksi kolom sistem kolom_db sebelum menyentuh database
        $validationError = $this->validateTreeKolomDb(
            $treeData,
            (string)($revRow['kategori_form'] ?? 'production'),
            $allExisting,
            $oldSubtreeIds,
            !empty($gridRows)
        );
        if ($validationError !== null) {
            return $this->response->setJSON(['status' => 'error', 'message' => $validationError]);
        }

        $this->allocatedParNums = [];

        // Pre-seed semua kolom_db eksplisit yang ada di subtree (termasuk multi_row_cells) agar alokasi otomatis sel baru tidak bentrok
        $seedUsed = function (array $n) use (&$seedUsed): void {
            if (!empty($n['kolom_db']) && preg_match('/^par(\d+)/i', trim((string)$n['kolom_db']), $mSeed)) {
                $this->allocatedParNums[] = (int)$mSeed[1];
            }
            if (!empty($n['multi_row_cells']) && is_array($n['multi_row_cells'])) {
                foreach ($n['multi_row_cells'] as $mcSeed) {
                    if (!empty($mcSeed['kolom_db']) && preg_match('/^par(\d+)/i', trim((string)$mcSeed['kolom_db']), $mMc)) {
                        $this->allocatedParNums[] = (int)$mMc[1];
                    }
                }
            }
            if (!empty($n['children']) && is_array($n['children'])) {
                foreach ($n['children'] as $chSeed) {
                    if (is_array($chSeed)) {
                        $seedUsed($chSeed);
                    }
                }
            }
        };
        $seedUsed($treeData);

        $insertAfterId = (int)$this->request->getPost('insert_after_id');

        try {
            // Jalankan penyimpanan rekursif dengan memaksakan table_index tujuan ke seluruh cabang subtree
            $this->saveNodeRecursive($treeData, $revisionId, $rootParent, $keptIds, $gridRows, $hasSuffixMode, null, $targetTblIdx, $gridHeaderLabel);
        } catch (\RuntimeException $e) {
            return $this->response->setJSON(['status' => 'error', 'message' => $e->getMessage()]);
        }

        // Jika menambah kotak input sejajar tepat setelah sibling tertentu, rapikan urutan agar persis bersebelahan
        if ($editingNodeId <= 0 && $insertAfterId > 0 && !empty($keptIds)) {
            $newRootId = (int)$keptIds[0];
            $sibQuery  = $this->formParamModel
                ->where('revision_id', $revisionId)
                ->where('table_index', $targetTblIdx);
            if ($rootParent === null) {
                $sibQuery->where('parent_id', null);
            } else {
                $sibQuery->where('parent_id', $rootParent);
            }
            $sibRows = $sibQuery->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
            $orderedIds = [];
            $inserted   = false;
            foreach ($sibRows as $sr) {
                if (!empty($sr['posisi_grid'])) continue;
                $sid = (int)$sr['id'];
                if ($sid === $newRootId) continue;
                $orderedIds[] = $sid;
                if ($sid === $insertAfterId) {
                    $orderedIds[] = $newRootId;
                    $inserted = true;
                }
            }
            if (!$inserted) {
                $orderedIds[] = $newRootId;
            }
            foreach ($orderedIds as $ordIdx => $oid) {
                $this->formParamModel->protect(false)->update($oid, ['urutan' => $ordIdx + 1]);
            }
        }

        // Hapus node yang dibuang oleh Admin saat di dalam modal (atau sel grid lama jika pindah ke tabel Mendatar)
        $toDelete = array_diff($oldSubtreeIds, $keptIds);
        if (!empty($toDelete)) {
            $this->formParamModel->whereIn('id', $toDelete)->delete();
        }

        // Jika berpindah antar tabel, rapikan layout_mode dan konfigurasi stacked_tables untuk tabel asal jika jadi kosong
        $movedAcrossTable = ($editingNodeId > 0 && $oldTblIdx > 0 && $oldTblIdx !== $targetTblIdx);
        if ($movedAcrossTable) {
            $this->refreshRevisionAfterTableChange($revisionId, $revRow, [$oldTblIdx]);
        }

        $procCode  = $revRow['process_code'] ?? '';
        $revNum    = $revRow['revisi'] ?? '-';
        $namaUtama = $treeData['nama_parameter'] ?? 'Parameter';
        $jmlAnak   = isset($treeData['children']) && is_array($treeData['children']) ? count($treeData['children']) : 0;
        $jenisAksi = !empty($treeData['id']) ? 'EDIT PARAMETER' : 'TAMBAH PARAMETER';
        $moveNote  = $movedAcrossTable ? " (dipindah dari Tabel {$oldTblIdx} ke Tabel {$targetTblIdx})" : "";

        $this->catatLog(
            $jenisAksi,
            "Menyimpan parameter '{$namaUtama}'" . ($jmlAnak > 0 ? " beserta {$jmlAnak} sub-parameter" : "") . "{$moveNote} pada Revisi {$revNum}",
            $procCode
        );

        return $this->response->setJSON([
            'status'             => 'success',
            'target_table_index' => $targetTblIdx,
            'message'            => $movedAcrossTable
                ? "Parameter '{$namaUtama}' berhasil disimpan & dipindahkan ke Tabel {$targetTblIdx}!"
                : 'Struktur parameter berhasil disimpan!'
        ]);
    }

    /**
     * Normalisasi penulisan kolom_db (contoh: PAR12 -> par012)
     */
    private function normalizeKolomDb(string $rawCol): string
    {
        $rawCol = strtolower(trim($rawCol));
        if ($rawCol === '') {
            return '';
        }
        if (preg_match('/^par(\d+)([a-z]?)$/i', $rawCol, $m)) {
            return 'par' . str_pad((string)((int)$m[1]), 3, '0', STR_PAD_LEFT) . strtolower($m[2]);
        }
        return $rawCol;
    }

    /**
     * Validasi pohon parameter agar tidak ada dua parameter memakai kolom_db yang sama
     * dan tidak menimpa kolom sistem (par001, par008, par009, par044, par045 di Production).
     */
    private function validateTreeKolomDb(array &$node, string $kategori, array $allExisting, array $oldSubtreeIds, bool $hasGridRows): ?string
    {
        $rules = $this->getParSlotRules($kategori);

        $existingById = [];
        $occupiedCols = []; // col_lower => nama_parameter
        $occupiedBase = []; // base_num => nama_parameter (khusus sel matriks bersuffix)

        foreach ($allExisting as $ex) {
            $exId = (int)$ex['id'];
            $existingById[$exId] = $ex;

            if (in_array($exId, $oldSubtreeIds, true)) {
                continue;
            }
            if (!empty($ex['kolom_db'])) {
                $normEx = $this->normalizeKolomDb((string)$ex['kolom_db']);
                $occupiedCols[$normEx] = $ex['nama_parameter'] ?? ('ID ' . $exId);
                if (!empty($ex['posisi_grid']) && preg_match('/^par(\d+)[a-z]$/i', $normEx, $mB)) {
                    $occupiedBase[(int)$mB[1]] = $ex['nama_parameter'] ?? ('ID ' . $exId);
                }
            }
        }

        $seenInSubmission = [];

        $checkCol = function (string &$rawColField, string $displayName, int $checkNodeId) use (&$seenInSubmission, $rules, $existingById, $occupiedCols, $occupiedBase): ?string {
            $rawCol = trim($rawColField);
            if ($rawCol === '') {
                return null;
            }
            $normCol = $this->normalizeKolomDb($rawCol);
            $rawColField = $normCol;

            if (!preg_match('/^par(\d+)([a-z]?)$/i', $normCol, $m)) {
                return "Format kode kolom DB '{$rawCol}' pada parameter '{$displayName}' tidak valid! Gunakan format seperti par010 atau kosongkan agar diisi otomatis.";
            }

            $parNum = (int)$m[1];
            $prevCol = ($checkNodeId && isset($existingById[$checkNodeId]['kolom_db']))
                ? $this->normalizeKolomDb((string)$existingById[$checkNodeId]['kolom_db'])
                : '';
            $isUnchangedExisting = ($prevCol !== '' && $prevCol === $normCol);

            if (!$isUnchangedExisting) {
                if ($parNum < 1 || $parNum > $rules['max_num']) {
                    $maxLbl = 'par' . str_pad((string)$rules['max_num'], 3, '0', STR_PAD_LEFT);
                    return "Kode kolom '{$normCol}' pada parameter '{$displayName}' berada di luar batas kolom tabel {$rules['kategori']} (par001 s/d {$maxLbl})!";
                }
                if (in_array($parNum, $rules['reserved_nums'], true)) {
                    $resList = implode(', ', array_map(fn($n) => 'par' . str_pad((string)$n, 3, '0', STR_PAD_LEFT), $rules['reserved_nums']));
                    return "Kode kolom '{$normCol}' dikunci untuk sistem Production ({$resList}: Blok Sampel / Time IN / Time OUT / Status). Silakan pilih nomor par lain atau kosongkan agar otomatis!";
                }
            }

            if (isset($seenInSubmission[$normCol])) {
                return "Terdeteksi duplikasi kode kolom '{$normCol}' antara parameter '{$seenInSubmission[$normCol]}' dan '{$displayName}'!";
            }
            $seenInSubmission[$normCol] = $displayName;

            if (isset($occupiedCols[$normCol]) || isset($occupiedBase[$parNum])) {
                $owner = $occupiedCols[$normCol] ?? $occupiedBase[$parNum];
                return "Kode kolom '{$normCol}' sudah digunakan oleh parameter '{$owner}' pada revisi ini! Kosongkan kolom DB agar dicarikan slot otomatis.";
            }

            return null;
        };

        $checkMinMax = function (array $item, string $displayName): ?string {
            $tipe = strtolower(trim((string)($item['tipe_input'] ?? '')));
            if ($tipe !== 'number') {
                return null;
            }
            $hasMin = isset($item['batas_min']) && $item['batas_min'] !== '' && is_numeric($item['batas_min']);
            $hasMax = isset($item['batas_max']) && $item['batas_max'] !== '' && is_numeric($item['batas_max']);
            if ($hasMin && $hasMax && (float)$item['batas_min'] > (float)$item['batas_max']) {
                return "Batas Minimum ({$item['batas_min']}) pada parameter '{$displayName}' tidak boleh lebih besar dari Batas Maksimum ({$item['batas_max']})!";
            }

            // Validasi rentang_ganda (JSON array objek [{min,max},...] atau CSV "min1,max1,min2,max2")
            if (!empty($item['rentang_ganda'])) {
                $rgRaw = $item['rentang_ganda'];
                if (is_string($rgRaw)) {
                    $rgTrim = trim($rgRaw);
                    $rgDec  = (str_starts_with($rgTrim, '[') || str_starts_with($rgTrim, '{')) ? json_decode($rgTrim, true) : null;
                    if (is_array($rgDec)) {
                        foreach ($rgDec as $idxRg => $seg) {
                            if (is_array($seg) && isset($seg['min'], $seg['max']) && $seg['min'] !== '' && $seg['max'] !== '' && is_numeric($seg['min']) && is_numeric($seg['max'])) {
                                if ((float)$seg['min'] > (float)$seg['max']) {
                                    $rNo = $idxRg + 1;
                                    return "Rentang Ganda #{$rNo} pada parameter '{$displayName}' tidak valid: Minimum ({$seg['min']}) lebih besar dari Maksimum ({$seg['max']})!";
                                }
                            }
                        }
                    } else {
                        $nums = array_values(array_filter(array_map('trim', explode(',', $rgTrim)), static fn($v) => $v !== ''));
                        for ($k = 0; $k + 1 < count($nums); $k += 2) {
                            if (is_numeric($nums[$k]) && is_numeric($nums[$k + 1]) && (float)$nums[$k] > (float)$nums[$k + 1]) {
                                $rNo = (int)($k / 2) + 1;
                                return "Rentang Ganda #{$rNo} pada parameter '{$displayName}' tidak valid: Minimum ({$nums[$k]}) lebih besar dari Maksimum ({$nums[$k + 1]})!";
                            }
                        }
                    }
                } elseif (is_array($rgRaw)) {
                    foreach ($rgRaw as $idxRg => $seg) {
                        if (is_array($seg) && isset($seg['min'], $seg['max']) && $seg['min'] !== '' && $seg['max'] !== '' && is_numeric($seg['min']) && is_numeric($seg['max'])) {
                            if ((float)$seg['min'] > (float)$seg['max']) {
                                $rNo = $idxRg + 1;
                                return "Rentang Ganda #{$rNo} pada parameter '{$displayName}' tidak valid: Minimum ({$seg['min']}) lebih besar dari Maksimum ({$seg['max']})!";
                            }
                        }
                    }
                }
            }

            // Validasi satuan_opsi (tiap unit dengan min & max numerik)
            if (!empty($item['satuan_opsi'])) {
                $units = is_string($item['satuan_opsi']) ? json_decode($item['satuan_opsi'], true) : $item['satuan_opsi'];
                if (is_array($units)) {
                    foreach ($units as $u) {
                        if (!is_array($u)) continue;
                        $uHasMin = isset($u['min']) && $u['min'] !== '' && is_numeric($u['min']);
                        $uHasMax = isset($u['max']) && $u['max'] !== '' && is_numeric($u['max']);
                        if ($uHasMin && $uHasMax && (float)$u['min'] > (float)$u['max']) {
                            $uName = trim((string)($u['unit'] ?? 'Satuan'));
                            return "Batas Minimum ({$u['min']}) pada satuan '{$uName}' parameter '{$displayName}' tidak boleh lebih besar dari Batas Maksimum ({$u['max']})!";
                        }
                    }
                }
            }

            return null;
        };

        $walk = function (array &$curr) use (&$walk, $checkCol, $checkMinMax, $hasGridRows): ?string {
            $children        = (!empty($curr['children']) && is_array($curr['children'])) ? $curr['children'] : [];
            $hasChildren     = count($children) > 0;
            $explicitRowMode = strtolower(trim((string)($curr['row_mode'] ?? '')));
            $isCustomMulti   = (!$hasChildren && ($curr['jenis_elemen'] ?? 'input') === 'input' && $explicitRowMode === 'multi' && !empty($curr['multi_row_cells']) && is_array($curr['multi_row_cells']));
            $isLegacyGridCol = (!$hasChildren && ($curr['jenis_elemen'] ?? 'input') === 'input' && $explicitRowMode === '' && $hasGridRows);

            if ($isCustomMulti) {
                $parentLabel = (string)($curr['nama_parameter'] ?? 'Parameter');
                $tolErr = $checkMinMax($curr, $parentLabel);
                if ($tolErr !== null) {
                    return $tolErr;
                }
                foreach ($curr['multi_row_cells'] as &$mc) {
                    if (!is_array($mc)) continue;
                    $mcCol = (string)($mc['kolom_db'] ?? '');
                    $mcLbl = trim((string)($mc['label'] ?? 'Baris'));
                    $mcId  = !empty($mc['id']) ? (int)$mc['id'] : 0;
                    $err   = $checkCol($mcCol, $parentLabel . ' [' . $mcLbl . ']', $mcId);
                    if ($err !== null) {
                        return $err;
                    }
                    $mcTolErr = $checkMinMax($mc, $parentLabel . ' [' . $mcLbl . ']');
                    if ($mcTolErr !== null) {
                        return $mcTolErr;
                    }
                    $mc['kolom_db'] = $mcCol !== '' ? $mcCol : null;
                }
                unset($mc);
            } elseif ($isLegacyGridCol) {
                $tolErr = $checkMinMax($curr, (string)($curr['nama_parameter'] ?? 'Parameter'));
                if ($tolErr !== null) {
                    return $tolErr;
                }
            } elseif (!$hasChildren && ($curr['jenis_elemen'] ?? 'input') === 'input') {
                $currLabel = (string)($curr['nama_parameter'] ?? 'Parameter');
                $tolErr    = $checkMinMax($curr, $currLabel);
                if ($tolErr !== null) {
                    return $tolErr;
                }
                $rawCol = (string)($curr['kolom_db'] ?? '');
                $nodeId = !empty($curr['id']) ? (int)$curr['id'] : 0;
                $err    = $checkCol($rawCol, $currLabel, $nodeId);
                if ($err !== null) {
                    return $err;
                }
                if ($rawCol !== '') {
                    $curr['kolom_db'] = $rawCol;
                }
            }

            // Validasi batas toleransi sel Sub-Matriks jika ada
            $subMatCfg = \App\Libraries\SubMatrixHelper::parseConfig($curr);
            if ($subMatCfg !== null && !empty($subMatCfg['rows']) && is_array($subMatCfg['rows'])) {
                $smTitle = (string)($curr['nama_parameter'] ?? 'Sub-Matriks');
                foreach ($subMatCfg['rows'] as $smRow) {
                    $rLbl = trim((string)($smRow['label'] ?? 'Baris'));
                    foreach (($smRow['cells'] ?? []) as $smCell) {
                        if (!is_array($smCell)) continue;
                        $smTolErr = $checkMinMax([
                            'tipe_input' => $smCell['tipe_input'] ?? ($smCell['type'] ?? ''),
                            'batas_min'  => $smCell['batas_min'] ?? ($smCell['min'] ?? null),
                            'batas_max'  => $smCell['batas_max'] ?? ($smCell['max'] ?? null),
                        ], "{$smTitle} [{$rLbl}]");
                        if ($smTolErr !== null) {
                            return $smTolErr;
                        }
                    }
                }
            }

            if ($hasChildren) {
                foreach ($curr['children'] as &$ch) {
                    $err = $walk($ch);
                    if ($err !== null) {
                        return $err;
                    }
                }
            }

            return null;
        };

        return $walk($node);
    }

    private function collectSubtreeNonGridIds(int $rootId, array $allParams, array &$collected, bool $includeGrid = false)
    {
        $collected[] = $rootId;
        foreach ($allParams as $p) {
            if ((int)$p['parent_id'] === $rootId && ($includeGrid || empty($p['posisi_grid']))) {
                $this->collectSubtreeNonGridIds((int)$p['id'], $allParams, $collected, $includeGrid);
            }
        }
    }

    private function generateNextParCode(int $revisionId, string $suffix = ''): string
    {
        $revRow   = $this->formRevModel->find($revisionId);
        $kategori = $revRow['kategori_form'] ?? 'production';
        $rules    = $this->getParSlotRules((string)$kategori);

        $existingParams = $this->formParamModel->where('revision_id', $revisionId)->findAll();
        $usedNums = [];
        foreach ($existingParams as $ep) {
            if (!empty($ep['kolom_db']) && preg_match('/^par(\d+)/i', trim((string)$ep['kolom_db']), $matches)) {
                $usedNums[(int)$matches[1]] = true;
            }
        }
        foreach ($this->allocatedParNums as $allocNum) {
            $usedNums[(int)$allocNum] = true;
        }

        $reservedMap = array_flip($rules['reserved_nums']);
        for ($candidateNum = 1; $candidateNum <= $rules['max_num']; $candidateNum++) {
            if (isset($reservedMap[$candidateNum])) {
                continue;
            }
            if (!isset($usedNums[$candidateNum])) {
                $this->allocatedParNums[] = $candidateNum;
                return 'par' . str_pad((string)$candidateNum, 3, '0', STR_PAD_LEFT) . $suffix;
            }
        }

        throw new \RuntimeException(
            "Gagal mengalokasikan kode parameter baru pada revisi ini."
        );
    }

    private function saveNodeRecursive(array $node, int $revisionId, $parentId, array &$keptIds, array $gridRows, bool $hasSuffixMode, ?string $inheritedShiftRule = null, ?int $forcedTableIndex = null, string $gridHeaderLabel = '')
    {
        $nodeId      = !empty($node['id']) ? (int)$node['id'] : null;
        $children    = (!empty($node['children']) && is_array($node['children'])) ? $node['children'] : [];
        $hasChildren = count($children) > 0;

        // Cek apakah node ini adalah Blok Sub-Matriks Menyamping (Multi-Kolom pada Startup Menurun)
        $subMatrixCfg = \App\Libraries\SubMatrixHelper::parseConfig($node);
        if ($subMatrixCfg !== null) {
            $this->saveSubMatrixNode($node, $subMatrixCfg, $revisionId, $parentId, $keptIds, $inheritedShiftRule, $forcedTableIndex);
            return;
        }

        // Cek mode baris daun:
        // 1. Explicit 'multi' (Per-Parameter Multi-Baris / Matriks dari modal)
        // 2. Explicit 'single' (1 Baris Biasa — tidak dipaksa mengikuti matriks kolom lain di tabel yang sama)
        // 3. Unset '' (Fallback kompatibilitas caller lama: ikuti $gridRows tabel jika ada)
        $explicitRowMode       = strtolower(trim((string)($node['row_mode'] ?? '')));
        $isCustomMultiRow      = (!$hasChildren && ($node['jenis_elemen'] ?? 'input') === 'input' && $explicitRowMode === 'multi' && !empty($node['multi_row_cells']) && is_array($node['multi_row_cells']));
        $isForegoingLeafColumn = (!$hasChildren && ($node['jenis_elemen'] ?? 'input') === 'input' && $explicitRowMode === '' && !empty($gridRows));

        $tipeInput      = null;
        $kolomDb        = null;
        $batasMin       = null;
        $batasMax       = null;
        $satuanOpsi     = null;
        $isReadonly     = 0;
        $isRequired     = 0;
        $rumusOtomatis  = null;
        $isExclusive    = !empty($node['is_exclusive']) ? 1 : 0;
        $standarDinamis = (!empty($node['standar_dinamis']) && is_array($node['standar_dinamis']))
            ? json_encode($node['standar_dinamis'], JSON_UNESCAPED_UNICODE) : null;
        $opsiDropdown   = null;
        $stepValue      = 'any';
        $rentangGanda   = null;
        $targetEvaluasi = null;

        if (!$hasChildren && ($node['jenis_elemen'] ?? 'input') === 'input' && !$isForegoingLeafColumn && !$isCustomMultiRow) {
            $tipeInput  = $node['tipe_input'] ?: 'text';
            $kolomDb    = !empty($node['kolom_db']) ? $this->normalizeKolomDb((string)$node['kolom_db']) : $this->generateNextParCode($revisionId);
            $isReadonly = !empty($node['is_readonly']) ? 1 : 0;

            if ($tipeInput === 'number') {
                $batasMin = (isset($node['batas_min']) && $node['batas_min'] !== '') ? (float)$node['batas_min'] : null;
                $batasMax = (isset($node['batas_max']) && $node['batas_max'] !== '') ? (float)$node['batas_max'] : null;
                $stepValue = !empty($node['step_value']) ? trim($node['step_value']) : 'any';
                if (!empty($node['rentang_ganda'])) {
                    $rentangGanda = is_array($node['rentang_ganda']) ? json_encode($node['rentang_ganda'], JSON_UNESCAPED_UNICODE) : trim($node['rentang_ganda']);
                }
                if (!empty($node['satuan_opsi']) && is_array($node['satuan_opsi'])) {
                    $satuanOpsi = json_encode($node['satuan_opsi'], JSON_UNESCAPED_UNICODE);
                }
                if (!empty($node['rumus_otomatis']) && is_array($node['rumus_otomatis']) && !empty($node['rumus_otomatis']['type'])) {
                    $rumusOtomatis = json_encode($node['rumus_otomatis'], JSON_UNESCAPED_UNICODE);
                    $isReadonly = 1; // Kolom rumus otomatis wajib Read-Only
                }
            } elseif ($tipeInput === 'dropdown_custom' || $tipeInput === 'date') {
                if (!empty($node['opsi_dropdown'])) {
                    $opsiDropdown = is_array($node['opsi_dropdown']) ? json_encode($node['opsi_dropdown'], JSON_UNESCAPED_UNICODE) : trim($node['opsi_dropdown']);
                }
            } elseif ($tipeInput === 'auto_judgment') {
                $targetEvaluasi = !empty($node['target_evaluasi']) ? trim($node['target_evaluasi']) : '*';
                $isReadonly = 1;
            }

            $isRequired = (!$isReadonly && !empty($node['is_required'])) ? 1 : 0;
        }

        if ($forcedTableIndex !== null && $forcedTableIndex > 0) {
            $tableIndex = $forcedTableIndex;
        } else {
            $tableIndex = !empty($node['table_index']) ? (int)$node['table_index'] : 1;
            if ($parentId && empty($node['table_index'])) {
                $parentRow = $this->formParamModel->find($parentId);
                if ($parentRow && !empty($parentRow['table_index'])) {
                    $tableIndex = (int)$parentRow['table_index'];
                }
            }
        }

        $urutan = !empty($node['urutan']) ? (int)$node['urutan'] : 0;
        if (!$nodeId) {
            $sibQuery = $this->formParamModel->where('revision_id', $revisionId);
            if ($parentId !== null && $parentId !== '') {
                $sibQuery->where('parent_id', (int)$parentId);
            } else {
                $sibQuery->where('parent_id IS NULL', null, false)
                    ->where('table_index', $tableIndex);
            }
            $existingSibs = $sibQuery->findAll();
            $maxSibUrutan = 0;
            $usedSibUrutan = [];
            foreach ($existingSibs as $es) {
                if (!empty($es['posisi_grid'])) {
                    continue;
                }
                $uVal = (int)($es['urutan'] ?? 0);
                if ($uVal > $maxSibUrutan) {
                    $maxSibUrutan = $uVal;
                }
                if ($uVal > 0) {
                    $usedSibUrutan[$uVal] = true;
                }
            }
            if ($urutan <= 0 || isset($usedSibUrutan[$urutan])) {
                $urutan = $maxSibUrutan + 1;
            }
        } elseif ($urutan <= 0) {
            $last = $this->formParamModel->where('revision_id', $revisionId)->orderBy('urutan', 'DESC')->first();
            $urutan = $last ? ((int)$last['urutan'] + 1) : 1;
        }

        $shiftRule = strtolower(trim((string)($node['shift_rule'] ?? 'all')));
        if (!in_array($shiftRule, ['all', 'split_abc', 'shift_a', 'shift_ab', 'shift_bc'], true)) {
            $shiftRule = 'all';
        }
        if ($parentId !== null && $inheritedShiftRule !== null) {
            $shiftRule = $inheritedShiftRule;
        } elseif ($shiftRule === 'all' && $parentId) {
            $pRowShift = $this->formParamModel->find($parentId);
            if (!empty($pRowShift['shift_rule']) && $pRowShift['shift_rule'] !== 'all') {
                $shiftRule = $pRowShift['shift_rule'];
            }
        }

        $stdNormalized = $this->normalizeMultilineText($node['standar_nilai'] ?? '');
        $rowData = [
            'revision_id'     => $revisionId,
            'parent_id'       => $parentId ?: null,
            'table_index'     => $tableIndex,
            'nama_parameter'  => $this->normalizeMultilineText($node['nama_parameter'] ?? '', 'Parameter'),
            'kolom_db'        => $kolomDb,
            'tipe_input'      => $tipeInput,
            'batas_min'       => $batasMin,
            'batas_max'       => $batasMax,
            'satuan_opsi'     => $satuanOpsi,
            'is_readonly'     => $isReadonly,
            'is_required'     => $isRequired,
            'shift_rule'      => $shiftRule,
            'matrix_config'   => null,
            'is_exclusive'    => $isExclusive,
            'rumus_otomatis'  => $rumusOtomatis,
            'standar_dinamis' => $standarDinamis,
            'opsi_dropdown'   => $opsiDropdown,
            'step_value'      => $stepValue,
            'rentang_ganda'   => $rentangGanda,
            'target_evaluasi' => $targetEvaluasi,
            'standar_nilai'   => $stdNormalized !== '' ? $stdNormalized : null,
            'urutan'          => $urutan,
        ];

        if ($nodeId) {
            $this->formParamModel->protect(false)->update($nodeId, $rowData);
            $savedId = $nodeId;
        } else {
            $this->formParamModel->protect(false)->insert($rowData);
            $savedId = (int)$this->formParamModel->getInsertID();
        }
        $keptIds[] = $savedId;

        // Simpan sel sub-baris jika mode Multi-Baris kustom per-parameter aktif, atau fallback sinkronisasi matriks Foregoing
        if ($isCustomMultiRow) {
            $this->saveCustomMultiRowCells($savedId, $revisionId, $node, $keptIds, $tableIndex, $shiftRule);
        } elseif ($isForegoingLeafColumn) {
            $this->syncForegoingColumnCells($savedId, $revisionId, $node, $gridRows, $hasSuffixMode, $gridHeaderLabel);
        }

        // Simpan anak-anak di bawahnya secara rekursif (Level 2 -> Level 3 -> Level 4 -> dst.)
        foreach ($children as $idx => $childNode) {
            if (empty($childNode['urutan'])) {
                $childNode['urutan'] = $idx + 1;
            }
            $this->saveNodeRecursive($childNode, $revisionId, $savedId, $keptIds, $gridRows, $hasSuffixMode, $shiftRule, $tableIndex, $gridHeaderLabel);
        }
    }

    /**
     * Normalisasi newline (\r\n / \r -> \n) dan rapikan spasi tepi tanpa menghapus
     * baris baru bertumpuk di dalam teks parameter/standar.
     */
    private function normalizeMultilineText($val, string $fallback = ''): string
    {
        $str = str_replace(["\r\n", "\r"], "\n", (string)($val ?? ''));
        $str = trim($str);
        return $str !== '' ? $str : $fallback;
    }

    /**
     * Simpan Blok Sub-Matriks Menyamping (Induk dengan matrix_config -> Baris Sub-Item -> Sel per Kolom).
     * Otomatis mempertahankan ID & kolom_db lama saat mengedit agar histori operator tidak terputus.
     */
    private function saveSubMatrixNode(array $node, array $cfg, int $revisionId, $parentId, array &$keptIds, ?string $inheritedShiftRule = null, ?int $forcedTableIndex = null): void
    {
        $nodeId = !empty($node['id']) ? (int)$node['id'] : null;
        $urutan = !empty($node['urutan']) ? (int)$node['urutan'] : 0;
        if ($urutan <= 0) {
            $last = $this->formParamModel->where('revision_id', $revisionId)->orderBy('urutan', 'DESC')->first();
            $urutan = $last ? ((int)$last['urutan'] + 1) : 1;
        }

        $tableIndex = ($forcedTableIndex !== null && $forcedTableIndex > 0)
            ? $forcedTableIndex
            : (!empty($node['table_index']) ? (int)$node['table_index'] : 1);
        $shiftRule  = strtolower(trim((string)($node['shift_rule'] ?? ($inheritedShiftRule ?? 'all'))));
        if (!in_array($shiftRule, ['all', 'shift_a', 'shift_ab', 'shift_bc'], true)) {
            $shiftRule = 'all';
        }

        $cleanMatrixJson = json_encode([
            'columns'    => $cfg['columns'],
            'std_header' => $cfg['std_header'] ?? '',
        ], JSON_UNESCAPED_UNICODE);

        $parentStdNormalized = $this->normalizeMultilineText($node['standar_nilai'] ?? '');
        $parentPayload = [
            'revision_id'     => $revisionId,
            'parent_id'       => $parentId ?: null,
            'table_index'     => $tableIndex,
            'nama_parameter'  => $this->normalizeMultilineText($node['nama_parameter'] ?? '', 'Sub-Matriks'),
            'kolom_db'        => null,
            'tipe_input'      => 'sub_matrix',
            'batas_min'       => null,
            'batas_max'       => null,
            'posisi_grid'     => null,
            'satuan_opsi'     => null,
            'is_readonly'     => 0,
            'is_required'     => 0,
            'shift_rule'      => $shiftRule,
            'matrix_config'   => $cleanMatrixJson,
            'is_exclusive'    => 0,
            'rumus_otomatis'  => null,
            'standar_dinamis' => null,
            'opsi_dropdown'   => null,
            'step_value'      => 'any',
            'rentang_ganda'   => null,
            'target_evaluasi' => null,
            'standar_nilai'   => $parentStdNormalized !== '' ? $parentStdNormalized : null,
            'urutan'          => $urutan,
        ];

        if ($nodeId) {
            $this->formParamModel->protect(false)->update($nodeId, $parentPayload);
            $savedParentId = $nodeId;
        } else {
            $this->formParamModel->protect(false)->insert($parentPayload);
            $savedParentId = (int)$this->formParamModel->getInsertID();
        }
        $keptIds[] = $savedParentId;

        $rows = (!empty($node['children']) && is_array($node['children'])) ? array_values($node['children']) : [];
        foreach ($rows as $rIdx => $rowNode) {
            $rowId = !empty($rowNode['id']) ? (int)$rowNode['id'] : null;
            $rowStdNormalized = $this->normalizeMultilineText($rowNode['standar_nilai'] ?? '');
            $rowPayload = [
                'revision_id'     => $revisionId,
                'parent_id'       => $savedParentId,
                'table_index'     => $tableIndex,
                'nama_parameter'  => $this->normalizeMultilineText($rowNode['nama_parameter'] ?? '', 'Baris ' . ($rIdx + 1)),
                'kolom_db'        => null,
                'tipe_input'      => null,
                'batas_min'       => null,
                'batas_max'       => null,
                'posisi_grid'     => null,
                'satuan_opsi'     => null,
                'is_readonly'     => 0,
                'is_required'     => 0,
                'shift_rule'      => $shiftRule,
                'matrix_config'   => null,
                'is_exclusive'    => 0,
                'rumus_otomatis'  => null,
                'standar_dinamis' => null,
                'opsi_dropdown'   => null,
                'step_value'      => 'any',
                'rentang_ganda'   => null,
                'target_evaluasi' => null,
                'standar_nilai'   => $rowStdNormalized !== '' ? $rowStdNormalized : null,
                'urutan'          => $rIdx + 1,
            ];

            if ($rowId) {
                $this->formParamModel->protect(false)->update($rowId, $rowPayload);
                $savedRowId = $rowId;
            } else {
                $this->formParamModel->protect(false)->insert($rowPayload);
                $savedRowId = (int)$this->formParamModel->getInsertID();
            }
            $keptIds[] = $savedRowId;

            // Map sel-sel yang dikirim berdasarkan posisi_grid (col.key) atau urutan
            $postedCells = (!empty($rowNode['children']) && is_array($rowNode['children'])) ? array_values($rowNode['children']) : [];
            $cellsByKey  = [];
            foreach ($postedCells as $pc) {
                $pk = trim((string)($pc['posisi_grid'] ?? ''));
                if ($pk !== '') {
                    $cellsByKey[$pk] = $pc;
                }
            }

            foreach ($cfg['columns'] as $cIdx => $colDef) {
                $cKey     = $colDef['key'];
                $cellData = $cellsByKey[$cKey] ?? ($postedCells[$cIdx] ?? []);
                $cellId   = !empty($cellData['id']) ? (int)$cellData['id'] : null;

                $cellTipe = !empty($cellData['tipe_input']) ? (string)$cellData['tipe_input'] : (string)$colDef['tipe_input'];
                $cellColDb = !empty($cellData['kolom_db'])
                    ? $this->normalizeKolomDb((string)$cellData['kolom_db'])
                    : $this->generateNextParCode($revisionId);

                $cMin = null;
                $cMax = null;
                $cRg  = null;
                $cOpt = null;
                $cStep = !empty($cellData['step_value']) ? (string)$cellData['step_value'] : ($colDef['step_value'] ?? 'any');

                if ($cellTipe === 'number') {
                    $cMin = (isset($cellData['batas_min']) && $cellData['batas_min'] !== '' && $cellData['batas_min'] !== null) ? (float)$cellData['batas_min'] : null;
                    $cMax = (isset($cellData['batas_max']) && $cellData['batas_max'] !== '' && $cellData['batas_max'] !== null) ? (float)$cellData['batas_max'] : null;
                    if (!empty($cellData['rentang_ganda'])) {
                        $cRg = is_array($cellData['rentang_ganda']) ? json_encode($cellData['rentang_ganda'], JSON_UNESCAPED_UNICODE) : trim((string)$cellData['rentang_ganda']);
                    }
                } elseif ($cellTipe === 'dropdown_custom') {
                    $rawOpt = !empty($cellData['opsi_dropdown']) ? $cellData['opsi_dropdown'] : ($colDef['opsi_dropdown'] ?? '');
                    if (!empty($rawOpt)) {
                        $cOpt = is_array($rawOpt) ? json_encode($rawOpt, JSON_UNESCAPED_UNICODE) : trim((string)$rawOpt);
                    }
                }

                $cellReq = isset($cellData['is_required']) ? (!empty($cellData['is_required']) ? 1 : 0) : (!empty($colDef['is_required']) ? 1 : 0);

                $cellPayload = [
                    'revision_id'     => $revisionId,
                    'parent_id'       => $savedRowId,
                    'table_index'     => $tableIndex,
                    'nama_parameter'  => \App\Libraries\SubMatrixHelper::fullColLabel($colDef),
                    'kolom_db'        => $cellColDb,
                    'tipe_input'      => $cellTipe,
                    'batas_min'       => $cMin,
                    'batas_max'       => $cMax,
                    'posisi_grid'     => $cKey,
                    'satuan_opsi'     => null,
                    'is_readonly'     => 0,
                    'is_required'     => $cellReq,
                    'shift_rule'      => $shiftRule,
                    'matrix_config'   => null,
                    'is_exclusive'    => 0,
                    'rumus_otomatis'  => null,
                    'standar_dinamis' => null,
                    'opsi_dropdown'   => $cOpt,
                    'step_value'      => $cStep,
                    'rentang_ganda'   => $cRg,
                    'target_evaluasi' => null,
                    'standar_nilai'   => ($cStd = $this->normalizeMultilineText($cellData['standar_nilai'] ?? '')) !== '' ? $cStd : null,
                    'urutan'          => $cIdx + 1,
                ];

                if ($cellId) {
                    $this->formParamModel->protect(false)->update($cellId, $cellPayload);
                    $savedCellId = $cellId;
                } else {
                    $this->formParamModel->protect(false)->insert($cellPayload);
                    $savedCellId = (int)$this->formParamModel->getInsertID();
                }
                $keptIds[] = $savedCellId;
            }
        }
    }

    /**
     * Simpan sel-sel Multi-Baris / Matriks kustom per-parameter (mode 'inline' maupun 'left_col').
     * Otomatis mempertahankan ID & kolom_db lama saat mengedit agar histori operator tidak pernah terputus.
     */
    private function saveCustomMultiRowCells(int $headerLeafId, int $revisionId, array $colConfig, array &$keptIds, int $tableIndex, string $shiftRule): void
    {
        $existingCells = $this->formParamModel
            ->where('revision_id', $revisionId)
            ->where('parent_id', $headerLeafId)
            ->orderBy('urutan', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        $existingById = [];
        foreach ($existingCells as $ec) {
            $existingById[(int)$ec['id']] = $ec;
        }

        $tipeInput      = !empty($colConfig['tipe_input']) ? (string)$colConfig['tipe_input'] : 'number';
        $isReadonly     = !empty($colConfig['is_readonly']) ? 1 : 0;
        $batasMin       = null;
        $batasMax       = null;
        $satuanOpsi     = null;
        $rumusOtomatis  = null;
        $opsiDropdown   = null;
        $stepValue      = 'any';
        $rentangGanda   = null;
        $targetEvaluasi = null;

        if ($tipeInput === 'number') {
            $batasMin  = (isset($colConfig['batas_min']) && $colConfig['batas_min'] !== '') ? (float)$colConfig['batas_min'] : null;
            $batasMax  = (isset($colConfig['batas_max']) && $colConfig['batas_max'] !== '') ? (float)$colConfig['batas_max'] : null;
            $stepValue = !empty($colConfig['step_value']) ? trim((string)$colConfig['step_value']) : 'any';
            if (!empty($colConfig['rentang_ganda'])) {
                $rentangGanda = is_array($colConfig['rentang_ganda'])
                    ? json_encode($colConfig['rentang_ganda'], JSON_UNESCAPED_UNICODE)
                    : trim((string)$colConfig['rentang_ganda']);
            }
            if (!empty($colConfig['satuan_opsi']) && is_array($colConfig['satuan_opsi'])) {
                $satuanOpsi = json_encode($colConfig['satuan_opsi'], JSON_UNESCAPED_UNICODE);
            }
            if (!empty($colConfig['rumus_otomatis']) && is_array($colConfig['rumus_otomatis']) && !empty($colConfig['rumus_otomatis']['type'])) {
                $rumusOtomatis = json_encode($colConfig['rumus_otomatis'], JSON_UNESCAPED_UNICODE);
                $isReadonly = 1;
            }
        } elseif ($tipeInput === 'dropdown_custom' || $tipeInput === 'date') {
            if (!empty($colConfig['opsi_dropdown'])) {
                $opsiDropdown = is_array($colConfig['opsi_dropdown'])
                    ? json_encode($colConfig['opsi_dropdown'], JSON_UNESCAPED_UNICODE)
                    : trim((string)$colConfig['opsi_dropdown']);
            }
        } elseif ($tipeInput === 'auto_judgment') {
            $targetEvaluasi = !empty($colConfig['target_evaluasi']) ? trim((string)$colConfig['target_evaluasi']) : '*';
            $isReadonly = 1;
        }

        $isRequired = (!$isReadonly && !empty($colConfig['is_required'])) ? 1 : 0;

        $lblMode = (strtolower(trim((string)($colConfig['multi_row_label_mode'] ?? 'left_col'))) === 'inline') ? 'inline' : 'left_col';
        if ($lblMode === 'inline') {
            $stdMarker = \App\Libraries\GridBlockHelper::INLINE_LABEL_MARKER;
        } else {
            $hdrLbl    = trim((string)($colConfig['multi_row_header_label'] ?? ''));
            $hdrLvl    = max(0, min(5, (int)($colConfig['multi_row_header_level'] ?? 0)));
            $stdMarker = \App\Libraries\GridBlockHelper::encodeHeaderMeta($hdrLbl !== '' ? $hdrLbl : 'Sample / Label', $hdrLvl);
        }

        $cells = is_array($colConfig['multi_row_cells'] ?? null) ? array_values($colConfig['multi_row_cells']) : [];
        foreach ($cells as $rIdx => $cell) {
            if (!is_array($cell)) continue;
            $rLabel = trim((string)($cell['label'] ?? ''));
            if ($rLabel === '') {
                $rLabel = 'Baris ' . ($rIdx + 1);
            }

            $cellId = (!empty($cell['id']) && isset($existingById[(int)$cell['id']])) ? (int)$cell['id'] : 0;
            $explicitCol = trim((string)($cell['kolom_db'] ?? ''));
            if ($explicitCol !== '') {
                $cellColDb = $this->normalizeKolomDb($explicitCol);
            } elseif ($cellId > 0 && !empty($existingById[$cellId]['kolom_db'])) {
                $cellColDb = $this->normalizeKolomDb((string)$existingById[$cellId]['kolom_db']);
            } else {
                $cellColDb = $this->generateNextParCode($revisionId);
            }

            $cellPayload = [
                'revision_id'     => $revisionId,
                'parent_id'       => $headerLeafId,
                'table_index'     => $tableIndex,
                'nama_parameter'  => $rLabel,
                'kolom_db'        => $cellColDb,
                'tipe_input'      => $tipeInput,
                'batas_min'       => $batasMin,
                'batas_max'       => $batasMax,
                'satuan_opsi'     => $satuanOpsi,
                'is_readonly'     => $isReadonly,
                'is_required'     => $isRequired,
                'shift_rule'      => $shiftRule,
                'rumus_otomatis'  => $rumusOtomatis,
                'opsi_dropdown'   => $opsiDropdown,
                'step_value'      => $stepValue,
                'rentang_ganda'   => $rentangGanda,
                'target_evaluasi' => $targetEvaluasi,
                'posisi_grid'     => $rLabel,
                'standar_nilai'   => $stdMarker,
                'urutan'          => $rIdx + 1,
            ];

            if ($cellId > 0) {
                $this->formParamModel->protect(false)->update($cellId, $cellPayload);
                $keptIds[] = $cellId;
            } else {
                $this->formParamModel->protect(false)->insert($cellPayload);
                $keptIds[] = (int)$this->formParamModel->getInsertID();
            }
        }
    }

    // Sinkronisasi pengaturan kolom header ke seluruh sel baris matriks Foregoing (X, Y, Z, θ)
    private function syncForegoingColumnCells(int $headerLeafId, int $revisionId, array $colConfig, array $gridRows, bool $hasSuffixMode, string $gridHeaderLabel = '')
    {
        $existingCells = $this->formParamModel
            ->where('revision_id', $revisionId)
            ->where('parent_id', $headerLeafId)
            ->orderBy('urutan', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        $parentHeaderRow = $this->formParamModel->find($headerLeafId);
        $headerTableIdx  = !empty($parentHeaderRow['table_index']) ? (int)$parentHeaderRow['table_index'] : 1;

        $cellMap = [];
        $baseParPrefix = null;
        foreach ($existingCells as $c) {
            if (!empty($c['posisi_grid'])) {
                $cellMap[$c['posisi_grid']] = $c;
            }
            if (!$baseParPrefix && !empty($c['kolom_db']) && preg_match('/^(par\d+)[a-z]$/i', $c['kolom_db'], $m)) {
                $baseParPrefix = strtolower($m[1]);
            }
        }

        if (!$baseParPrefix && $hasSuffixMode) {
            $baseParPrefix = $this->generateNextParCode($revisionId);
        }

        $tipeInput  = $colConfig['tipe_input'] ?: 'number';
        $isReadonly = !empty($colConfig['is_readonly']) ? 1 : 0;
        $batasMin   = (isset($colConfig['batas_min']) && $colConfig['batas_min'] !== '') ? (float)$colConfig['batas_min'] : null;
        $batasMax   = (isset($colConfig['batas_max']) && $colConfig['batas_max'] !== '') ? (float)$colConfig['batas_max'] : null;
        $satuanOpsi = (!empty($colConfig['satuan_opsi']) && is_array($colConfig['satuan_opsi']))
            ? json_encode($colConfig['satuan_opsi'], JSON_UNESCAPED_UNICODE) : null;
        $rumusOtomatis = (!empty($colConfig['rumus_otomatis']) && is_array($colConfig['rumus_otomatis']) && !empty($colConfig['rumus_otomatis']['type']))
            ? json_encode($colConfig['rumus_otomatis'], JSON_UNESCAPED_UNICODE) : null;
        $opsiDropdown = null;
        if (($tipeInput === 'dropdown_custom' || $tipeInput === 'date') && !empty($colConfig['opsi_dropdown'])) {
            $opsiDropdown = is_array($colConfig['opsi_dropdown'])
                ? json_encode($colConfig['opsi_dropdown'], JSON_UNESCAPED_UNICODE)
                : trim((string)$colConfig['opsi_dropdown']);
        }
        if ($rumusOtomatis !== null) {
            $isReadonly = 1;
        }
        $isRequired = (!$isReadonly && !empty($colConfig['is_required'])) ? 1 : 0;

        $keptCellIds = [];
        foreach ($gridRows as $rIdx => $rLabel) {
            $suffix = chr(97 + $rIdx); // a, b, c, d...
            if (isset($cellMap[$rLabel])) {
                $updCell = [
                    'table_index'    => $headerTableIdx,
                    'tipe_input'     => $tipeInput,
                    'batas_min'      => $batasMin,
                    'batas_max'      => $batasMax,
                    'satuan_opsi'    => $satuanOpsi,
                    'opsi_dropdown'  => $opsiDropdown,
                    'is_readonly'    => $isReadonly,
                    'is_required'    => $isRequired,
                    'rumus_otomatis' => $rumusOtomatis,
                    'urutan'         => $rIdx + 1,
                ];
                if ($gridHeaderLabel !== '') {
                    $updCell['standar_nilai'] = $gridHeaderLabel;
                }
                $this->formParamModel->protect(false)->update($cellMap[$rLabel]['id'], $updCell);
                $keptCellIds[] = (int)$cellMap[$rLabel]['id'];
            } else {
                $newColDb = $baseParPrefix ? ($baseParPrefix . $suffix) : $this->generateNextParCode($revisionId);
                $insCell = [
                    'revision_id'    => $revisionId,
                    'parent_id'      => $headerLeafId,
                    'table_index'    => $headerTableIdx,
                    'nama_parameter' => $rLabel,
                    'kolom_db'       => $newColDb,
                    'tipe_input'     => $tipeInput,
                    'batas_min'      => $batasMin,
                    'batas_max'      => $batasMax,
                    'satuan_opsi'    => $satuanOpsi,
                    'opsi_dropdown'  => $opsiDropdown,
                    'is_readonly'    => $isReadonly,
                    'is_required'    => $isRequired,
                    'rumus_otomatis' => $rumusOtomatis,
                    'posisi_grid'    => $rLabel,
                    'urutan'         => $rIdx + 1
                ];
                if ($gridHeaderLabel !== '') {
                    $insCell['standar_nilai'] = $gridHeaderLabel;
                }
                $this->formParamModel->protect(false)->insert($insCell);
                $keptCellIds[] = (int)$this->formParamModel->getInsertID();
            }
        }

        // Bersihkan sel posisi_grid lama yang tidak lagi sesuai dengan daftar baris matriks tabel tujuan
        foreach ($existingCells as $exC) {
            if (!empty($exC['posisi_grid']) && !in_array((int)$exC['id'], $keptCellIds, true)) {
                $this->formParamModel->delete((int)$exC['id']);
            }
        }
    }

    // Legacy single save fallback
    public function saveParameter()
    {
        return $this->saveTreeParameter();
    }

    public function saveSopNote()
    {
        $revisionId = (int)$this->request->getPost('revision_id');
        $catatanSop = $this->request->getPost('catatan_sop');
        $layoutMode = $this->request->getPost('layout_mode') ?: 'standard';

        if (!$revisionId) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Revision ID tidak valid!']);
        }

        $revRow = $this->formRevModel->find($revisionId);
        if (!$revRow) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Dokumen revisi tidak ditemukan!']);
        }

        $this->formRevModel->protect(false)->update($revisionId, [
            'catatan_sop' => $catatanSop,
            'layout_mode' => $layoutMode,
        ]);

        $this->catatLog(
            'UPDATE CATATAN SOP & LAYOUT',
            "Memperbarui Catatan SOP & Mode Layout pada Revisi " . ($revRow['revisi'] ?? '-'),
            $revRow['process_code'] ?? ''
        );

        return $this->response->setJSON(['status' => 'success', 'message' => 'Pengaturan Catatan SOP & Mode Layout berhasil disimpan!']);
    }

    /**
     * Simpan Konfigurasi Preset Standar Varian (Pilih Model / Tipe Chip / Lainnya - Opsi B)
     */
    public function savePresetConfig()
    {
        $revisionId = (int)$this->request->getPost('revision_id');
        $rawConfig  = (string)$this->request->getPost('preset_config');

        if (!$revisionId) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Revision ID tidak valid!']);
        }

        $revRow = $this->formRevModel->find($revisionId);
        if (!$revRow) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Dokumen revisi tidak ditemukan!']);
        }

        $presetJson = null;
        if (trim($rawConfig) !== '') {
            $decoded = json_decode($rawConfig, true);
            if (!is_array($decoded)) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Format JSON Preset Varian tidak valid!']);
            }
            $hasOptions = !empty($decoded['options']) && is_array($decoded['options']);
            $hasLabel   = trim((string)($decoded['label_dropdown'] ?? '')) !== '';
            if (!empty($decoded['enabled']) || $hasOptions || $hasLabel) {
                $presetJson = json_encode($decoded, JSON_UNESCAPED_UNICODE);
            }
        }

        $this->formRevModel->protect(false)->update($revisionId, [
            'preset_config' => $presetJson,
        ]);

        $this->catatLog(
            'UPDATE PRESET VARIAN',
            'Memperbarui pengaturan Preset Standar Varian (Model/Chip/Lainnya) pada Revisi ' . ($revRow['revisi'] ?? '-'),
            $revRow['process_code'] ?? ''
        );

        return $this->response->setJSON([
            'status'        => 'success',
            'preset_config' => $presetJson ? json_decode($presetJson, true) : null,
            'message'       => 'Pengaturan Preset Varian Standar berhasil disimpan!',
        ]);
    }

    /**
     * Simpan Konfigurasi Target Parameter untuk Standar Model (Mode Otomatis vs Pilih Target Sendiri)
     */
    public function saveModelStdTargets()
    {
        $revisionId = (int)$this->request->getPost('revision_id');
        $rawConfig  = (string)$this->request->getPost('model_std_targets');

        if (!$revisionId) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Revision ID tidak valid!']);
        }

        $revRow = $this->formRevModel->find($revisionId);
        if (!$revRow) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Dokumen revisi tidak ditemukan!']);
        }

        $saveJson   = null;
        $normalized = null;

        if (trim($rawConfig) !== '') {
            $decoded = json_decode($rawConfig, true);
            if (!is_array($decoded)) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Format JSON Target Standar Model tidak valid!']);
            }

            $mode = strtolower(trim((string)($decoded['mode'] ?? 'auto')));
            if ($mode === 'custom') {
                $rawTargets = is_array($decoded['targets'] ?? null) ? $decoded['targets'] : [];
                $cleanTargets = [];
                $seenKeys = [];

                foreach ($rawTargets as $t) {
                    if (!is_array($t)) continue;
                    $tType = strtolower(trim((string)($t['type'] ?? '')));
                    if (!in_array($tType, ['group', 'column', 'grid_row'], true)) continue;

                    $key   = trim((string)($t['key'] ?? ''));
                    $label = trim((string)($t['label'] ?? ''));
                    if ($key === '' || $label === '' || isset($seenKeys[$key])) continue;
                    $seenKeys[$key] = true;

                    $item = [
                        'key'   => $key,
                        'type'  => $tType,
                        'label' => $label,
                    ];

                    if ($tType === 'group') {
                        $item['group_name'] = trim((string)($t['group_name'] ?? $label));
                        $cols = [];
                        if (!empty($t['cols']) && is_array($t['cols'])) {
                            foreach ($t['cols'] as $c) {
                                $cLow = strtolower(trim((string)$c));
                                if ($cLow !== '' && !in_array($cLow, $cols, true)) {
                                    $cols[] = $cLow;
                                }
                            }
                        }
                        $item['cols'] = $cols;
                    } elseif ($tType === 'column') {
                        $col = strtolower(trim((string)($t['col'] ?? '')));
                        if ($col === '') continue;
                        $item['col'] = $col;
                    } elseif ($tType === 'grid_row') {
                        $gPos = trim((string)($t['grid_pos'] ?? $label));
                        if ($gPos === '') continue;
                        $item['grid_pos'] = $gPos;
                    }

                    $cleanTargets[] = $item;
                }

                if (empty($cleanTargets)) {
                    return $this->response->setJSON([
                        'status'  => 'error',
                        'message' => 'Pilih minimal 1 target parameter jika menggunakan Mode Pilih Target Sendiri!'
                    ]);
                }

                $normalized = [
                    'mode'    => 'custom',
                    'targets' => $cleanTargets,
                ];
                $saveJson = json_encode($normalized, JSON_UNESCAPED_UNICODE);
            }
        }

        $this->formRevModel->protect(false)->update($revisionId, [
            'model_std_targets' => $saveJson,
        ]);

        $targetSummary = $normalized
            ? ('Custom (' . count($normalized['targets']) . ' target: ' . implode(', ', array_column($normalized['targets'], 'label')) . ')')
            : 'Otomatis (Default)';

        $this->catatLog(
            'UPDATE TARGET STANDAR MODEL',
            'Memperbarui target Standar Model pada Revisi ' . ($revRow['revisi'] ?? '-') . ' menjadi ' . $targetSummary,
            $revRow['process_code'] ?? ''
        );

        return $this->response->setJSON([
            'status'            => 'success',
            'model_std_targets' => $normalized,
            'message'           => 'Target parameter untuk Standar Model berhasil disimpan!',
        ]);
    }

    /**
     * Simpan Konfigurasi Template & Kolom Sistem Output History (Web, Excel, PDF)
     */
    public function saveHistoryConfig()
    {
        $revisionId = (int)$this->request->getPost('revision_id');
        $rawConfig  = (string)$this->request->getPost('history_config');

        if (!$revisionId) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Revision ID tidak valid!']);
        }

        $revRow = $this->formRevModel->find($revisionId);
        if (!$revRow) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Dokumen revisi tidak ditemukan!']);
        }

        $decoded = [];
        if (trim($rawConfig) !== '') {
            $parsed = json_decode($rawConfig, true);
            if (!is_array($parsed)) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Format JSON Template History tidak valid!']);
            }
            $decoded = $parsed;
        }

        // Pertahankan konfigurasi stacked_tables yang sudah ada jika payload tidak mengirimkannya
        $existingHc = !empty($revRow['history_config'])
            ? (is_string($revRow['history_config']) ? json_decode($revRow['history_config'], true) : $revRow['history_config'])
            : [];
        if (!isset($decoded['stacked_tables']) && is_array($existingHc) && !empty($existingHc['stacked_tables'])) {
            $decoded['stacked_tables'] = $existingHc['stacked_tables'];
        }
        if (isset($decoded['multi_page_config'])) {
            $decoded['multi_page_config'] = \App\Libraries\StartupHistoryConfig::normalizeMultiPageConfig(
                $decoded['multi_page_config'],
                (string)($revRow['process_code'] ?? '')
            );
        }

        $katForm    = (string)($revRow['kategori_form'] ?? '');
        $normalized = \App\Libraries\StartupHistoryConfig::normalize($decoded, $katForm);
        $normalized['multi_page_config'] = \App\Libraries\StartupHistoryConfig::normalizeMultiPageConfig(
            $normalized['multi_page_config'] ?? null,
            (string)($revRow['process_code'] ?? '')
        );
        $mode       = $normalized['template_mode'] ?? 'default';
        $hasCustom  = \App\Libraries\StartupHistoryConfig::hasAnyNonDefaultConfig($normalized);
        $saveJson   = !$hasCustom ? null : json_encode($normalized, JSON_UNESCAPED_UNICODE);

        $this->formRevModel->protect(false)->update($revisionId, [
            'history_config' => $saveJson,
        ]);

        $this->catatLog(
            'UPDATE TEMPLATE HISTORY',
            'Memperbarui pengaturan Template & Kolom Sistem History (' . $mode . ') pada Revisi ' . ($revRow['revisi'] ?? '-'),
            $revRow['process_code'] ?? ''
        );

        return $this->response->setJSON([
            'status'         => 'success',
            'history_config' => $saveJson ? $normalized : null,
            'template_mode'  => $mode,
            'message'        => 'Pengaturan Template & Kolom History berhasil disimpan!',
        ]);
    }

    // --- FITUR TAMBAH & HAPUS TABEL BARU ---

    public function addTable()
    {
        $revisionId = (int)$this->request->getPost('revision_id');
        $tableName  = trim((string)$this->request->getPost('table_name'));
        $layoutType = trim((string)$this->request->getPost('layout_type')) ?: 'horizontal';
        $matrixRowsRaw = $this->request->getPost('matrix_rows');
        $firstColName  = trim((string)$this->request->getPost('first_col_name'));
        $initialParam   = trim((string)$this->request->getPost('initial_param_name'));
        $initialTipe    = trim((string)$this->request->getPost('initial_tipe_input')) ?: 'number';
        $pagePlacement  = strtolower(trim((string)($this->request->getPost('page_placement') ?? 'page_1')));
        $pageNumberReq  = (int)($this->request->getPost('page_number') ?? 2);
        $pageLabelReq   = trim((string)($this->request->getPost('page_label') ?? ''));
        $pageTitleReq   = trim((string)($this->request->getPost('page_title') ?? ''));

        if (!$revisionId || $tableName === '') {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Nama tabel dan ID revisi wajib diisi!']);
        }

        $revRow = $this->formRevModel->find($revisionId);
        if (!$revRow) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Dokumen revisi tidak ditemukan!']);
        }

        // Cari table_index maksimum saat ini
        $allParams = $this->formParamModel->where('revision_id', $revisionId)->findAll();
        $maxTableIdx = 0;
        $maxUrutan   = 0;
        foreach ($allParams as $p) {
            $t = !empty($p['table_index']) ? (int)$p['table_index'] : 1;
            if ($t > $maxTableIdx) $maxTableIdx = $t;
            $u = (int)$p['urutan'];
            if ($u > $maxUrutan) $maxUrutan = $u;
        }
        $newTableIdx = $maxTableIdx + 1;
        $nextUrutan  = $maxUrutan + 1;
        $this->allocatedParNums = [];

        try {
        if ($layoutType === 'matrix') {
            $matrixRows = [];
            if (is_array($matrixRowsRaw)) {
                $matrixRows = $matrixRowsRaw;
            } elseif (is_string($matrixRowsRaw)) {
                $decoded = json_decode($matrixRowsRaw, true);
                if (is_array($decoded)) {
                    $matrixRows = $decoded;
                } else {
                    $parts = explode(',', $matrixRowsRaw);
                    foreach ($parts as $pt) {
                        $pt = trim($pt);
                        if ($pt !== '') $matrixRows[] = $pt;
                    }
                }
            }
            if (empty($matrixRows)) {
                $matrixRows = ['Front 1', 'Front 2', 'Back 1', 'Back 2'];
            }

            // 1. Root Header Tabel
            $this->formParamModel->protect(false)->insert([
                'revision_id'    => $revisionId,
                'parent_id'      => null,
                'table_index'    => $newTableIdx,
                'nama_parameter' => $tableName,
                'urutan'         => $nextUrutan++,
            ]);
            $rootId = (int)$this->formParamModel->getInsertID();

            // 2. Kolom Daun Header Pertama
            $colName = $firstColName !== '' ? $firstColName : 'Result';
            $this->formParamModel->protect(false)->insert([
                'revision_id'    => $revisionId,
                'parent_id'      => $rootId,
                'table_index'    => $newTableIdx,
                'nama_parameter' => $colName,
                'urutan'         => $nextUrutan++,
            ]);
            $colId = (int)$this->formParamModel->getInsertID();

            // 3. Sel Baris Matriks untuk Kolom Pertama
            $basePar = $this->generateNextParCode($revisionId);
            $suffixes = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j'];
            foreach ($matrixRows as $rIdx => $rowName) {
                $suf = $suffixes[$rIdx % count($suffixes)];
                $this->formParamModel->protect(false)->insert([
                    'revision_id'    => $revisionId,
                    'parent_id'      => $colId,
                    'table_index'    => $newTableIdx,
                    'nama_parameter' => $rowName,
                    'posisi_grid'    => $rowName,
                    'kolom_db'       => $basePar . $suf,
                    'tipe_input'     => $initialTipe ?: 'number',
                    'standar_nilai'  => 'Sample',
                    'urutan'         => $nextUrutan++,
                ]);
            }
        } elseif ($layoutType === 'vertical') {
            // 1. Root Header Tabel Vertikal
            $this->formParamModel->protect(false)->insert([
                'revision_id'    => $revisionId,
                'parent_id'      => null,
                'table_index'    => $newTableIdx,
                'nama_parameter' => $tableName,
                'tipe_input'     => 'header_only',
                'standar_nilai'  => 'Checklist',
                'urutan'         => $nextUrutan++,
            ]);
            $rootId = (int)$this->formParamModel->getInsertID();

            // 2. Item Pemeriksaan Pertama
            $itemName = $initialParam !== '' ? $initialParam : 'Pemeriksaan 1';
            $colDb = $this->generateNextParCode($revisionId);
            $this->formParamModel->protect(false)->insert([
                'revision_id'    => $revisionId,
                'parent_id'      => $rootId,
                'table_index'    => $newTableIdx,
                'nama_parameter' => $itemName,
                'kolom_db'       => $colDb,
                'tipe_input'     => $initialTipe ?: 'dropdown_ok_ng',
                'urutan'         => $nextUrutan++,
            ]);
        } else {
            // Default: 'horizontal' (Single Row / Horizontal Card)
            // 1. Root Header Tabel
            $this->formParamModel->protect(false)->insert([
                'revision_id'    => $revisionId,
                'parent_id'      => null,
                'table_index'    => $newTableIdx,
                'nama_parameter' => $tableName,
                'urutan'         => $nextUrutan++,
            ]);
            $rootId = (int)$this->formParamModel->getInsertID();

            // 2. Kolom Input Pertama
            $paramName = $initialParam !== '' ? $initialParam : 'Parameter 1';
            $colDb = $this->generateNextParCode($revisionId);
            $this->formParamModel->protect(false)->insert([
                'revision_id'    => $revisionId,
                'parent_id'      => $rootId,
                'table_index'    => $newTableIdx,
                'nama_parameter' => $paramName,
                'kolom_db'       => $colDb,
                'tipe_input'     => $initialTipe ?: 'number',
                'urutan'         => $nextUrutan++,
            ]);
        }
        } catch (\RuntimeException $e) {
            return $this->response->setJSON(['status' => 'error', 'message' => $e->getMessage()]);
        }

        // Terapkan pilihan penempatan halaman (Halaman 1 vs Halaman 2, 3, dst.) ke history_config revisi
        $pageInfoMsg   = '';
        $savedHcJson   = $revRow['history_config'] ?? null;
        if ($newTableIdx >= 2 && $layoutType !== 'vertical') {
            $hcCur = !empty($revRow['history_config'])
                ? (is_string($revRow['history_config']) ? json_decode($revRow['history_config'], true) : $revRow['history_config'])
                : [];
            if (!is_array($hcCur)) {
                $hcCur = [];
            }
            $mpCur = \App\Libraries\StartupHistoryConfig::normalizeMultiPageConfig(
                $hcCur['multi_page_config'] ?? null,
                (string)($revRow['process_code'] ?? '')
            );

            $needSaveHc = false;
            if (in_array($pagePlacement, ['new_page_same', 'new_page_sep', 'join_page'], true)) {
                $targetPage = max(2, min(20, $pageNumberReq ?: 2));
                $mpCur['enabled'] = true;
                if ($pagePlacement === 'new_page_same') {
                    $mpCur['excel_mode'] = 'same_sheet';
                } elseif ($pagePlacement === 'new_page_sep') {
                    $mpCur['excel_mode'] = 'separate_sheet';
                }
                $mpCur['table_pages'][(string)$newTableIdx] = [
                    'page'         => $targetPage,
                    'label'        => mb_substr($pageLabelReq, 0, 31),
                    'custom_title' => mb_substr($pageTitleReq, 0, 200),
                ];
                $hcCur['multi_page_config'] = $mpCur;
                $needSaveHc = true;

                $modeDesc = ($mpCur['excel_mode'] === 'separate_sheet')
                    ? 'Sheet/Tab Excel Berbeda'
                    : 'Sheet Excel Sama — Atas-Bawah (Bolak-Balik)';
                $pageInfoMsg = " & ditempatkan ke Halaman {$targetPage} ({$modeDesc})";
            } elseif (!empty($mpCur['enabled']) && !empty($mpCur['split_tables_as_pages'])) {
                // Jika mode auto-split lama sedang aktif tetapi user memilih "Tetap di Halaman 1", kunci eksplisit ke page=1
                $mpCur['table_pages'][(string)$newTableIdx] = [
                    'page'         => 1,
                    'label'        => '',
                    'custom_title' => '',
                ];
                $hcCur['multi_page_config'] = $mpCur;
                $needSaveHc = true;
            }

            if ($needSaveHc) {
                $savedHcJson = !\App\Libraries\StartupHistoryConfig::hasAnyNonDefaultConfig($hcCur)
                    ? null
                    : json_encode($hcCur, JSON_UNESCAPED_UNICODE);
                $this->formRevModel->protect(false)->update($revisionId, [
                    'history_config' => $savedHcJson,
                ]);
            }
        }

        $this->catatLog(
            'TAMBAH TABEL BARU',
            "Menambahkan Tabel {$newTableIdx} ('{$tableName}') dengan bentuk " . strtoupper($layoutType) . "{$pageInfoMsg} pada Revisi " . ($revRow['revisi'] ?? '-'),
            $revRow['process_code'] ?? ''
        );

        return $this->response->setJSON([
            'status'         => 'success',
            'table_index'    => $newTableIdx,
            'history_config' => $savedHcJson,
            'message'        => "Tabel {$newTableIdx} ('{$tableName}') berhasil ditambahkan{$pageInfoMsg}!"
        ]);
    }

    public function deleteTable()
    {
        $revisionId = (int)$this->request->getPost('revision_id');
        $tableIndex = (int)$this->request->getPost('table_index');

        if (!$revisionId || !$tableIndex) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Parameter tidak lengkap!']);
        }

        $revRow = $this->formRevModel->find($revisionId);
        if (!$revRow) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Dokumen revisi tidak ditemukan!']);
        }

        $count = $this->formParamModel
            ->where('revision_id', $revisionId)
            ->where('table_index', $tableIndex)
            ->countAllResults();

        if ($count === 0) {
            return $this->response->setJSON(['status' => 'error', 'message' => "Tabel {$tableIndex} tidak ditemukan!"]);
        }

        $this->formParamModel
            ->where('revision_id', $revisionId)
            ->where('table_index', $tableIndex)
            ->delete();

        // Bersihkan konfigurasi lipat tabel (stacked_tables) & multi_page_config.table_pages untuk table_index yang baru dihapus
        if (!empty($revRow['history_config'])) {
            $hcCur = is_string($revRow['history_config'])
                ? json_decode($revRow['history_config'], true)
                : $revRow['history_config'];
            $hcModified = false;
            if (is_array($hcCur) && isset($hcCur['stacked_tables'][(string)$tableIndex])) {
                unset($hcCur['stacked_tables'][(string)$tableIndex]);
                if (empty($hcCur['stacked_tables'])) {
                    unset($hcCur['stacked_tables']);
                }
                $hcModified = true;
            }
            if (is_array($hcCur) && isset($hcCur['multi_page_config']['table_pages'][(string)$tableIndex])) {
                unset($hcCur['multi_page_config']['table_pages'][(string)$tableIndex]);
                $hcModified = true;
            }
            if ($hcModified) {
                $hcNew  = !\App\Libraries\StartupHistoryConfig::hasAnyNonDefaultConfig($hcCur)
                    ? null
                    : json_encode($hcCur, JSON_UNESCAPED_UNICODE);
                $this->formRevModel->protect(false)->update($revisionId, ['history_config' => $hcNew]);
            }
        }

        $this->catatLog(
            'HAPUS TABEL',
            "Menghapus seluruh Tabel {$tableIndex} ({$count} parameter) pada Revisi " . ($revRow['revisi'] ?? '-'),
            $revRow['process_code'] ?? ''
        );

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => "Tabel {$tableIndex} beserta seluruh parameternya berhasil dihapus."
        ]);
    }

    /**
     * Ubah Tipe Layout Tabel (Mendatar 1 Baris <-> Matriks Grid 2D <-> Menurun Vertikal untuk Startup)
     * tanpa perlu membuat ulang seluruh parameter dari awal.
     */
    public function editTableType()
    {
        $revisionId      = (int)$this->request->getPost('revision_id');
        $tableIndex      = max(1, (int)($this->request->getPost('table_index') ?: 1));
        $targetType      = strtolower(trim((string)$this->request->getPost('target_type')));
        $matrixRowsRaw   = $this->request->getPost('matrix_rows');
        $gridHeaderLabel = trim((string)$this->request->getPost('grid_header_label'));
        $gridHeaderLevel = max(0, min(5, (int)($this->request->getPost('grid_header_level') ?? 0)));
        if ($gridHeaderLabel !== '' && $gridHeaderLabel !== \App\Libraries\GridBlockHelper::INLINE_LABEL_MARKER) {
            $gridHeaderLabel = \App\Libraries\GridBlockHelper::encodeHeaderMeta($gridHeaderLabel, $gridHeaderLevel);
        }
        $colCodeMode     = strtolower(trim((string)$this->request->getPost('col_code_mode'))) ?: 'suffix';
        $rawStackGroup    = $this->request->getPost('stack_parent_group');
        $hasStackParam    = ($rawStackGroup !== null);
        $stackGroupClean  = trim((string)$rawStackGroup);
        $rawTablePageMode = $this->request->getPost('table_page_mode');
        $hasPageModeParam = ($rawTablePageMode !== null);
        $tablePageMode    = strtolower(trim((string)$rawTablePageMode));
        $tablePageNum     = max(2, min(20, (int)($this->request->getPost('table_page_number') ?: 2)));
        $tablePageLabel   = trim((string)($this->request->getPost('table_page_label') ?? ''));
        $tablePageTitle   = trim((string)($this->request->getPost('table_page_title') ?? ''));

        if (!$revisionId || !in_array($targetType, ['horizontal', 'matrix', 'vertical'], true)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Parameter revisi atau tipe tabel tujuan tidak valid!'
            ]);
        }

        $revRow = $this->formRevModel->find($revisionId);
        if (!$revRow) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Dokumen revisi tidak ditemukan!'
            ]);
        }

        $katForm   = strtolower(trim((string)($revRow['kategori_form'] ?? 'production')));
        $isStartup = in_array($katForm, ['startup', 'startup_horizontal'], true);

        if ($targetType === 'vertical' && !$isStartup) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Tipe Menurun (Vertikal Checklist) hanya tersedia untuk form kategori Startup.'
            ]);
        }

        $allParams = $this->formParamModel
            ->where('revision_id', $revisionId)
            ->orderBy('urutan', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        if (empty($allParams)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Form ini belum memiliki parameter untuk diubah tipenya.'
            ]);
        }

        // Identifikasi node & keturunan Sub-Matriks (matrix_config) agar tidak ikut diratakan secara keliru
        $childrenByParent = [];
        $subMatrixIds     = [];
        foreach ($allParams as $p) {
            $pid = !empty($p['parent_id']) ? (int)$p['parent_id'] : 0;
            $childrenByParent[$pid][] = $p;
        }
        $markSubtree = function (int $nid) use (&$markSubtree, &$subMatrixIds, $childrenByParent): void {
            $subMatrixIds[$nid] = true;
            foreach ($childrenByParent[$nid] ?? [] as $ch) {
                $markSubtree((int)$ch['id']);
            }
        };
        foreach ($allParams as $p) {
            if (!empty($p['matrix_config'])) {
                $markSubtree((int)$p['id']);
            }
        }

        // Kumpulkan parameter target tabel & peta kolom yang dipakai tabel lain
        $tableParams         = [];
        $occupiedColsOutside = [];
        $occupiedBaseOutside = [];
        foreach ($allParams as $p) {
            $tIdx = !empty($p['table_index']) ? (int)$p['table_index'] : 1;
            $inScope = ($targetType === 'vertical') ? true : ($tIdx === $tableIndex);
            if ($inScope) {
                $tableParams[] = $p;
            } else {
                $col = strtolower(trim((string)($p['kolom_db'] ?? '')));
                if ($col !== '') {
                    $occupiedColsOutside[$col] = true;
                    if (preg_match('/^(par\d+)[a-z]?$/i', $col, $mBase)) {
                        $occupiedBaseOutside[strtolower($mBase[1])] = true;
                    }
                }
            }
        }

        if (empty($tableParams)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => "Tabel {$tableIndex} tidak memiliki parameter!"
            ]);
        }

        // Deteksi tipe lama tabel ini untuk keperluan log & pesan hasil
        $oldHasGrid = false;
        foreach ($tableParams as $tp) {
            if (!empty($tp['posisi_grid']) && empty($subMatrixIds[(int)$tp['id']])) {
                $oldHasGrid = true;
                break;
            }
        }
        $oldType = ($katForm === 'startup') ? 'vertical' : ($oldHasGrid ? 'matrix' : 'horizontal');

        // Helper: cari daftar leaf kolom header (node non-grid yang tidak punya anak non-grid & bukan bagian Sub-Matriks)
        $extractHeaderLeaves = function (array $paramsSubset) use ($subMatrixIds): array {
            $nonGrid = [];
            $parentsWithNonGrid = [];
            foreach ($paramsSubset as $p) {
                $pid = (int)$p['id'];
                if (!empty($subMatrixIds[$pid])) {
                    continue;
                }
                if (trim((string)($p['posisi_grid'] ?? '')) === '') {
                    $nonGrid[] = $p;
                    if (!empty($p['parent_id'])) {
                        $parentsWithNonGrid[(int)$p['parent_id']] = true;
                    }
                }
            }
            $leaves = [];
            foreach ($nonGrid as $ng) {
                if (empty($parentsWithNonGrid[(int)$ng['id']])) {
                    $leaves[] = $ng;
                }
            }
            return $leaves;
        };

        // Helper: ambil anak posisi_grid milik satu header leaf
        $gridKidsByParent = [];
        foreach ($tableParams as $tp) {
            $tid = (int)$tp['id'];
            if (!empty($subMatrixIds[$tid])) {
                continue;
            }
            if (trim((string)($tp['posisi_grid'] ?? '')) !== '' && !empty($tp['parent_id'])) {
                $gridKidsByParent[(int)$tp['parent_id']][] = $tp;
            }
        }

        // Parse daftar baris matriks jika tujuan adalah 'matrix'
        $matrixRows = [];
        if ($targetType === 'matrix') {
            $rawList = [];
            if (is_array($matrixRowsRaw)) {
                $rawList = $matrixRowsRaw;
            } elseif (is_string($matrixRowsRaw)) {
                $decoded = json_decode($matrixRowsRaw, true);
                $rawList = is_array($decoded) ? $decoded : explode(',', $matrixRowsRaw);
            }
            $seenRowLower = [];
            foreach ($rawList as $rItem) {
                $rClean = trim((string)$rItem);
                if ($rClean === '') continue;
                $rLow = strtolower($rClean);
                if (!isset($seenRowLower[$rLow])) {
                    $seenRowLower[$rLow] = true;
                    $matrixRows[] = $rClean;
                }
            }
            if (empty($matrixRows)) {
                return $this->response->setJSON([
                    'status'  => 'error',
                    'message' => 'Daftar baris sampel untuk Matriks Grid 2D wajib diisi minimal 1 baris!'
                ]);
            }
            if ($colCodeMode === 'suffix' && count($matrixRows) > 26) {
                return $this->response->setJSON([
                    'status'  => 'error',
                    'message' => 'Mode suffix huruf (a–z) mendukung maksimal 26 baris sampel. Gunakan mode kode par berurutan jika lebih dari 26 baris.'
                ]);
            }
            if ($gridHeaderLabel === '') {
                $gridHeaderLabel = ($katForm === 'foregoing') ? 'Pos' : 'Sample / Label';
            }
        }

        $headerLeaves = $extractHeaderLeaves($tableParams);
        if (empty($headerLeaves) && $targetType !== 'vertical') {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => "Tidak ditemukan kolom parameter yang dapat dikonversi pada Tabel {$tableIndex}."
            ]);
        }

        // Pre-seed semua nomor par yang sudah dipakai di seluruh revisi agar alokasi baru tidak bentrok
        $this->allocatedParNums = [];
        foreach ($allParams as $ap) {
            if (!empty($ap['kolom_db']) && preg_match('/^par(\d+)/i', trim((string)$ap['kolom_db']), $mSeed)) {
                $this->allocatedParNums[] = (int)$mSeed[1];
            }
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $newKategori   = $katForm;
            $newLayoutMode = $revRow['layout_mode'] ?? 'standard';
            $hcCurrent     = !empty($revRow['history_config'])
                ? (is_string($revRow['history_config']) ? json_decode($revRow['history_config'], true) : $revRow['history_config'])
                : [];
            if (!is_array($hcCurrent)) {
                $hcCurrent = [];
            }

            // Helper meratakan baris matriks menjadi 1 baris tunggal (dipakai oleh target 'horizontal' dan 'vertical')
            $flattenLeavesToSingleRow = function (array $leaves) use ($revisionId, $gridKidsByParent, $occupiedColsOutside): int {
                $usedColsNow = $occupiedColsOutside;
                $converted   = 0;

                foreach ($leaves as $leaf) {
                    $leafId   = (int)$leaf['id'];
                    $gridKids = $gridKidsByParent[$leafId] ?? [];

                    if (!empty($gridKids)) {
                        $tpl = $gridKids[0];
                        $rawTplCol = trim((string)($tpl['kolom_db'] ?? ''));
                        if (preg_match('/^(par\d+)[a-z]$/i', $rawTplCol, $mStrip)) {
                            $candCol = strtolower($mStrip[1]);
                        } else {
                            $candCol = strtolower($rawTplCol);
                        }

                        if ($candCol === '' || isset($usedColsNow[$candCol])) {
                            $candCol = $this->generateNextParCode($revisionId);
                        }
                        $usedColsNow[$candCol] = true;
                        if (preg_match('/^par(\d+)/i', $candCol, $mNum)) {
                            $this->allocatedParNums[] = (int)$mNum[1];
                        }

                        $this->formParamModel->protect(false)->update($leafId, [
                            'kolom_db'        => $candCol,
                            'tipe_input'      => $tpl['tipe_input'] ?: 'number',
                            'batas_min'       => $tpl['batas_min'] ?? null,
                            'batas_max'       => $tpl['batas_max'] ?? null,
                            'satuan_opsi'     => $tpl['satuan_opsi'] ?? null,
                            'is_readonly'     => (int)($tpl['is_readonly'] ?? 0),
                            'is_required'     => (int)($tpl['is_required'] ?? 0),
                            'is_exclusive'    => (int)($tpl['is_exclusive'] ?? 0),
                            'rumus_otomatis'  => $tpl['rumus_otomatis'] ?? null,
                            'opsi_dropdown'   => $tpl['opsi_dropdown'] ?? null,
                            'step_value'      => !empty($tpl['step_value']) ? $tpl['step_value'] : 'any',
                            'rentang_ganda'   => $tpl['rentang_ganda'] ?? null,
                            'target_evaluasi' => $tpl['target_evaluasi'] ?? null,
                            'shift_rule'      => $tpl['shift_rule'] ?? null,
                        ]);

                        $kidIds = array_map(static fn($k) => (int)$k['id'], $gridKids);
                        $this->formParamModel->whereIn('id', $kidIds)->delete();
                        $converted++;
                    } else {
                        $existingCol = strtolower(trim((string)($leaf['kolom_db'] ?? '')));
                        if ($existingCol !== '') {
                            $usedColsNow[$existingCol] = true;
                        }
                    }
                }
                return $converted;
            };

            if ($targetType === 'horizontal') {
                if ($katForm === 'startup') {
                    $newKategori = 'startup_horizontal';
                }

                $flattenLeavesToSingleRow($headerLeaves);

                // Bersihkan header_only sisa addTable('vertical') pada root non-leaf jika ada
                foreach ($tableParams as $tp) {
                    $tid = (int)$tp['id'];
                    if (
                        empty($tp['parent_id']) &&
                        ($tp['tipe_input'] ?? '') === 'header_only' &&
                        !empty($childrenByParent[$tid])
                    ) {
                        $this->formParamModel->protect(false)->update($tid, ['tipe_input' => null]);
                    }
                }

                // Cek apakah masih ada tabel lain yang menggunakan Matriks 2D
                $stillHasMatrix = false;
                $remainingAll   = $this->formParamModel->where('revision_id', $revisionId)->findAll();
                foreach ($remainingAll as $rm) {
                    if (trim((string)($rm['posisi_grid'] ?? '')) !== '' && empty($subMatrixIds[(int)$rm['id']])) {
                        $stillHasMatrix = true;
                        break;
                    }
                }
                $newLayoutMode = $stillHasMatrix ? 'matrix_grid' : 'standard';

                $this->formRevModel->protect(false)->update($revisionId, [
                    'kategori_form' => $newKategori,
                    'layout_mode'   => $newLayoutMode,
                ]);
            } elseif ($targetType === 'matrix') {
                if ($katForm === 'startup') {
                    $newKategori = 'startup_horizontal';
                }
                $newLayoutMode = 'matrix_grid';

                // Tentukan daftar leaf yang dikonversi (lewati kolom header_only statis tanpa kolom_db kecuali jika semua leaf adalah header_only)
                $convertibleLeaves = [];
                foreach ($headerLeaves as $hl) {
                    $hlId = (int)$hl['id'];
                    $isPureStatic = (($hl['tipe_input'] ?? '') === 'header_only' && trim((string)($hl['kolom_db'] ?? '')) === '' && empty($gridKidsByParent[$hlId]));
                    if (!$isPureStatic) {
                        $convertibleLeaves[] = $hl;
                    }
                }
                if (empty($convertibleLeaves)) {
                    $convertibleLeaves = $headerLeaves;
                }

                $usedBasePars  = $occupiedBaseOutside;
                $usedExactCols = $occupiedColsOutside;

                foreach ($convertibleLeaves as $leafIdx => $leaf) {
                    $leafId       = (int)$leaf['id'];
                    $existingKids = $gridKidsByParent[$leafId] ?? [];
                    $existingByKey = [];
                    foreach ($existingKids as $ek) {
                        $existingByKey[strtolower(trim((string)$ek['posisi_grid']))] = $ek;
                    }

                    $tpl = $existingKids[0] ?? $leaf;

                    // Tentukan kode dasar parXXX untuk mode suffix
                    $basePar = '';
                    if ($colCodeMode === 'suffix') {
                        foreach ($existingKids as $ek) {
                            if (!empty($ek['kolom_db']) && preg_match('/^(par\d+)[a-z]?$/i', trim((string)$ek['kolom_db']), $mBp)) {
                                $basePar = $this->normalizeKolomDb($mBp[1]);
                                break;
                            }
                        }
                        if ($basePar === '' && !empty($leaf['kolom_db']) && preg_match('/^(par\d+)[a-z]?$/i', trim((string)$leaf['kolom_db']), $mBp)) {
                            $basePar = $this->normalizeKolomDb($mBp[1]);
                        }
                        if ($basePar === '' || isset($usedBasePars[$basePar])) {
                            $basePar = $this->generateNextParCode($revisionId);
                        }
                        $usedBasePars[$basePar] = true;
                        if (preg_match('/^par(\d+)/i', $basePar, $mNum)) {
                            $this->allocatedParNums[] = (int)$mNum[1];
                        }
                    }

                    $keptKidIds = [];
                    foreach ($matrixRows as $rIdx => $rowName) {
                        $rKey     = strtolower($rowName);
                        $existRow = $existingByKey[$rKey] ?? null;

                        if ($colCodeMode === 'suffix') {
                            $cellColDb = $basePar . chr(97 + $rIdx);
                        } else {
                            $candSeq = '';
                            if ($existRow && !empty($existRow['kolom_db']) && !preg_match('/^par\d+[a-z]$/i', trim((string)$existRow['kolom_db']))) {
                                $candSeq = $this->normalizeKolomDb((string)$existRow['kolom_db']);
                            } elseif ($rIdx === 0 && !empty($leaf['kolom_db']) && !preg_match('/^par\d+[a-z]$/i', trim((string)$leaf['kolom_db']))) {
                                $candSeq = $this->normalizeKolomDb((string)$leaf['kolom_db']);
                            }
                            if ($candSeq === '' || isset($usedExactCols[$candSeq])) {
                                $candSeq = $this->generateNextParCode($revisionId);
                            }
                            $cellColDb = $candSeq;
                        }
                        $usedExactCols[strtolower($cellColDb)] = true;
                        $urutanCell = 1000 + ($leafIdx * 100) + $rIdx;

                        if ($existRow) {
                            $this->formParamModel->protect(false)->update((int)$existRow['id'], [
                                'table_index'    => $tableIndex,
                                'nama_parameter' => $rowName,
                                'posisi_grid'    => $rowName,
                                'standar_nilai'  => $gridHeaderLabel,
                                'kolom_db'       => $cellColDb,
                                'urutan'         => $urutanCell,
                            ]);
                            $keptKidIds[] = (int)$existRow['id'];
                        } else {
                            $this->formParamModel->protect(false)->insert([
                                'revision_id'     => $revisionId,
                                'parent_id'       => $leafId,
                                'table_index'     => $tableIndex,
                                'nama_parameter'  => $rowName,
                                'posisi_grid'     => $rowName,
                                'standar_nilai'   => $gridHeaderLabel,
                                'kolom_db'        => $cellColDb,
                                'tipe_input'      => !empty($tpl['tipe_input']) && $tpl['tipe_input'] !== 'header_only' ? $tpl['tipe_input'] : 'number',
                                'batas_min'       => $tpl['batas_min'] ?? null,
                                'batas_max'       => $tpl['batas_max'] ?? null,
                                'satuan_opsi'     => $tpl['satuan_opsi'] ?? null,
                                'is_readonly'     => (int)($tpl['is_readonly'] ?? 0),
                                'is_required'     => (int)($tpl['is_required'] ?? 0),
                                'is_exclusive'    => (int)($tpl['is_exclusive'] ?? 0),
                                'rumus_otomatis'  => $tpl['rumus_otomatis'] ?? null,
                                'opsi_dropdown'   => $tpl['opsi_dropdown'] ?? null,
                                'step_value'      => !empty($tpl['step_value']) ? $tpl['step_value'] : 'any',
                                'rentang_ganda'   => $tpl['rentang_ganda'] ?? null,
                                'target_evaluasi' => $tpl['target_evaluasi'] ?? null,
                                'shift_rule'      => $tpl['shift_rule'] ?? null,
                                'urutan'          => $urutanCell,
                            ]);
                            $keptKidIds[] = (int)$this->formParamModel->getInsertID();
                        }
                    }

                    // Hapus baris matriks lama yang sudah dibuang user
                    foreach ($existingKids as $ek) {
                        if (!in_array((int)$ek['id'], $keptKidIds, true)) {
                            $this->formParamModel->delete((int)$ek['id']);
                        }
                    }

                    // Jadikan leaf header murni sebagai kolom header matriks
                    $this->formParamModel->protect(false)->update($leafId, [
                        'kolom_db'       => null,
                        'tipe_input'     => null,
                        'batas_min'      => null,
                        'batas_max'      => null,
                        'rumus_otomatis' => null,
                        'is_readonly'    => 0,
                        'is_required'    => 0,
                    ]);
                }

                $this->formRevModel->protect(false)->update($revisionId, [
                    'kategori_form' => $newKategori,
                    'layout_mode'   => $newLayoutMode,
                ]);
            } elseif ($targetType === 'vertical') {
                $newKategori   = 'startup';
                $newLayoutMode = 'standard';

                $flattenLeavesToSingleRow($headerLeaves);

                // Satukan seluruh table_index ke 1 agar semua item tampil utuh pada Tabel Vertikal Startup
                $this->formParamModel->protect(false)
                    ->where('revision_id', $revisionId)
                    ->set(['table_index' => 1])
                    ->update();

                $this->formRevModel->protect(false)->update($revisionId, [
                    'kategori_form' => $newKategori,
                    'layout_mode'   => $newLayoutMode,
                ]);
            }

            // Simpan / perbarui konfigurasi Lipat / Tumpuk Tabel (stacked_tables) & Multi-Halaman di history_config JSON
            $updatedHistCfg = is_array($hcCurrent) ? $hcCurrent : [];
            $needSaveHc     = false;
            if ($targetType === 'vertical') {
                if (!empty($updatedHistCfg['stacked_tables'])) {
                    unset($updatedHistCfg['stacked_tables']);
                    $needSaveHc = true;
                }
                if (!empty($updatedHistCfg['multi_page_config']['split_tables_as_pages']) || !empty($updatedHistCfg['multi_page_config']['table_pages'])) {
                    $updatedHistCfg['multi_page_config']['split_tables_as_pages'] = false;
                    $updatedHistCfg['multi_page_config']['table_pages'] = [];
                    if (empty($updatedHistCfg['multi_page_config']['linked_processes'])) {
                        $updatedHistCfg['multi_page_config']['enabled'] = false;
                    }
                    $needSaveHc = true;
                }
            } elseif ($tableIndex >= 2 && ($hasStackParam || $hasPageModeParam)) {
                $mpCur = \App\Libraries\StartupHistoryConfig::normalizeMultiPageConfig(
                    $updatedHistCfg['multi_page_config'] ?? null,
                    (string)($revRow['process_code'] ?? '')
                );
                if (in_array($tablePageMode, ['same_sheet', 'separate_sheet'], true)) {
                    // Mode Halaman Baru: keluarkan dari stacked_tables dan tetapkan nomor halaman eksplisit untuk tabel ini saja
                    if (isset($updatedHistCfg['stacked_tables'][(string)$tableIndex])) {
                        unset($updatedHistCfg['stacked_tables'][(string)$tableIndex]);
                        if (empty($updatedHistCfg['stacked_tables'])) {
                            unset($updatedHistCfg['stacked_tables']);
                        }
                    }
                    $mpCur['enabled']    = true;
                    $mpCur['excel_mode'] = $tablePageMode;
                    $mpCur['table_pages'][(string)$tableIndex] = [
                        'page'         => $tablePageNum,
                        'label'        => mb_substr($tablePageLabel, 0, 31),
                        'custom_title' => mb_substr($tablePageTitle, 0, 200),
                    ];
                    $updatedHistCfg['multi_page_config'] = $mpCur;
                    $needSaveHc = true;
                } else {
                    // Bukan Halaman Baru -> atur stacked_tables seperti biasa (dan kembalikan tabel ini ke Halaman 1 bila user memilih sejajar)
                    if (!isset($updatedHistCfg['stacked_tables']) || !is_array($updatedHistCfg['stacked_tables'])) {
                        $updatedHistCfg['stacked_tables'] = [];
                    }
                    if ($hasStackParam && $stackGroupClean !== '') {
                        $updatedHistCfg['stacked_tables'][(string)$tableIndex] = ['parent_group' => $stackGroupClean];
                    } elseif ($hasStackParam) {
                        unset($updatedHistCfg['stacked_tables'][(string)$tableIndex]);
                    }
                    if (empty($updatedHistCfg['stacked_tables'])) {
                        unset($updatedHistCfg['stacked_tables']);
                    }
                    if ($hasPageModeParam && $tablePageMode === 'inline') {
                        if (!empty($mpCur['split_tables_as_pages'])) {
                            $mpCur['table_pages'][(string)$tableIndex] = ['page' => 1, 'label' => '', 'custom_title' => ''];
                        } else {
                            unset($mpCur['table_pages'][(string)$tableIndex]);
                        }
                        $stillHasOtherPage2 = \App\Libraries\StartupHistoryConfig::hasExplicitTablePage2Plus($mpCur);
                        if (!$stillHasOtherPage2 && empty($mpCur['split_tables_as_pages']) && empty($mpCur['linked_processes'])) {
                            $mpCur['enabled'] = false;
                        }
                        $updatedHistCfg['multi_page_config'] = $mpCur;
                    }
                    $needSaveHc = true;
                }
            }
            if ($needSaveHc) {
                $hcJson = !\App\Libraries\StartupHistoryConfig::hasAnyNonDefaultConfig($updatedHistCfg)
                    ? null
                    : json_encode($updatedHistCfg, JSON_UNESCAPED_UNICODE);
                $this->formRevModel->protect(false)->update($revisionId, [
                    'history_config' => $hcJson,
                ]);
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => 'error',
                    'message' => 'Transaksi database gagal saat mengubah tipe tabel.'
                ]);
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Gagal mengubah tipe tabel: ' . $e->getMessage()
            ]);
        }

        $typeLabels = [
            'horizontal' => 'Mendatar (1 Baris)',
            'matrix'     => 'Matriks Grid 2D (' . count($matrixRows) . ' Baris)',
            'vertical'   => 'Menurun (Vertikal Checklist)',
        ];
        $oldLbl = $typeLabels[$oldType] ?? strtoupper($oldType);
        $newLbl = $typeLabels[$targetType] ?? strtoupper($targetType);

        $stackMsgSuffix = '';
        if ($tableIndex >= 2 && $targetType !== 'vertical') {
            if ($tablePageMode === 'same_sheet') {
                $stackMsgSuffix = " & ditempatkan ke Halaman {$tablePageNum} (Sheet Excel Sama — Atas-Bawah)";
            } elseif ($tablePageMode === 'separate_sheet') {
                $stackMsgSuffix = " & ditempatkan ke Halaman {$tablePageNum} (Sheet/Tab Excel Berbeda)";
            } elseif ($hasStackParam) {
                $stackMsgSuffix = ($stackGroupClean !== '')
                    ? " & dilipat di bawah grup '{$stackGroupClean}' pada History/Excel/PDF"
                    : " (tampil sejajar di Halaman 1 pada History/Excel/PDF)";
            }
        }

        $this->catatLog(
            'EDIT TIPE TABEL',
            "Mengubah tipe Tabel {$tableIndex} dari {$oldLbl} menjadi {$newLbl}{$stackMsgSuffix} pada Revisi " . ($revRow['revisi'] ?? '-'),
            $revRow['process_code'] ?? ''
        );

        return $this->response->setJSON([
            'status'          => 'success',
            'new_kategori'    => $newKategori,
            'new_layout_mode' => $newLayoutMode,
            'history_config'  => !empty($updatedHistCfg) ? $updatedHistCfg : null,
            'message'         => "Tipe Tabel {$tableIndex} berhasil diubah menjadi {$newLbl}{$stackMsgSuffix}!"
        ]);
    }

    /**
     * Sinkronisasi ulang layout_mode dan pembersihan stacked_tables jika ada tabel asal yang menjadi kosong
     * setelah parameter dipindahkan ke tabel lain.
     */
    private function refreshRevisionAfterTableChange(int $revisionId, array $revRow, array $sourceTableIndexes): array
    {
        $remainingAll = $this->formParamModel->where('revision_id', $revisionId)->findAll();

        // Identifikasi ID milik Sub-Matriks Startup (bukan Matriks 2D reguler)
        $childrenMap  = [];
        $byId         = [];
        foreach ($remainingAll as $r) {
            $id = (int)$r['id'];
            $byId[$id] = $r;
            $pid = !empty($r['parent_id']) ? (int)$r['parent_id'] : 0;
            $childrenMap[$pid][] = $id;
        }
        $subMatrixIds = [];
        $markSubMatrix = function (int $nid) use (&$markSubMatrix, &$subMatrixIds, $childrenMap): void {
            $subMatrixIds[$nid] = true;
            foreach ($childrenMap[$nid] ?? [] as $cid) {
                $markSubMatrix($cid);
            }
        };
        foreach ($remainingAll as $r) {
            if (!empty($r['matrix_config'])) {
                $markSubMatrix((int)$r['id']);
            }
        }

        $stillHasMatrix    = false;
        $populatedTables   = [];
        foreach ($remainingAll as $r) {
            $tIdx = !empty($r['table_index']) ? (int)$r['table_index'] : 1;
            $populatedTables[$tIdx] = true;
            if (trim((string)($r['posisi_grid'] ?? '')) !== '' && empty($subMatrixIds[(int)$r['id']])) {
                $stillHasMatrix = true;
            }
        }

        $newLayoutMode = $stillHasMatrix ? 'matrix_grid' : 'standard';
        $updatePayload = ['layout_mode' => $newLayoutMode];

        // Bersihkan stacked_tables & multi_page_config.table_pages apabila tabel asal >= 2 sudah tidak punya parameter tersisa
        $hcRaw = $revRow['history_config'] ?? null;
        $hcArr = is_string($hcRaw) ? json_decode($hcRaw, true) : (is_array($hcRaw) ? $hcRaw : null);
        $hcChanged = false;
        if (is_array($hcArr)) {
            foreach ($sourceTableIndexes as $srcIdx) {
                $srcKey = (string)((int)$srcIdx);
                if ((int)$srcIdx >= 2 && empty($populatedTables[(int)$srcIdx])) {
                    if (isset($hcArr['stacked_tables'][$srcKey])) {
                        unset($hcArr['stacked_tables'][$srcKey]);
                        $hcChanged = true;
                    }
                    if (isset($hcArr['multi_page_config']['table_pages'][$srcKey])) {
                        unset($hcArr['multi_page_config']['table_pages'][$srcKey]);
                        $hcChanged = true;
                    }
                }
            }
            if ($hcChanged) {
                if (isset($hcArr['stacked_tables']) && empty($hcArr['stacked_tables'])) {
                    unset($hcArr['stacked_tables']);
                }
                $updatePayload['history_config'] = !\App\Libraries\StartupHistoryConfig::hasAnyNonDefaultConfig($hcArr)
                    ? null
                    : json_encode($hcArr, JSON_UNESCAPED_UNICODE);
            }
        }

        $this->formRevModel->protect(false)->update($revisionId, $updatePayload);

        return [
            'layout_mode'    => $newLayoutMode,
            'history_config' => $hcChanged
                ? (isset($updatePayload['history_config']) ? json_decode((string)$updatePayload['history_config'], true) : null)
                : (is_array($hcArr) ? $hcArr : null),
        ];
    }

    /**
     * Pindahkan satu atau beberapa parameter (beserta seluruh cabang sub-parameter di bawahnya)
     * dari satu tabel (misal Tabel 1) ke tabel lainnya (Tabel 2, Tabel 3, atau "+ Buat Tabel Baru").
     * Mendukung adaptasi cerdas lintas tipe tabel (Mendatar 1 Baris <-> Matriks Grid 2D) tanpa bentrok kolom_db.
     */
    public function moveParamsToTable()
    {
        $revisionId      = (int)$this->request->getPost('revision_id');
        $rawParamIds     = $this->request->getPost('param_ids');
        $targetTableRaw  = trim((string)($this->request->getPost('target_table_index') ?? ''));
        $targetParentRaw = $this->request->getPost('target_parent_id');
        $targetParentId  = ($targetParentRaw !== null && $targetParentRaw !== '') ? (int)$targetParentRaw : null;

        if (!$revisionId) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Revision ID tidak valid!']);
        }

        $revRow = $this->formRevModel->find($revisionId);
        if (!$revRow) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Dokumen revisi tidak ditemukan!']);
        }

        $katForm = strtolower(trim((string)($revRow['kategori_form'] ?? 'production')));
        if ($katForm === 'startup') {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Form Startup Menurun (Vertikal) hanya mendukung 1 tabel. Ubah dulu tipe tabel menjadi Mendatar jika ingin memisahkan ke beberapa tabel.'
            ]);
        }

        // Parsing daftar param_ids (mendukung array, JSON string, atau comma-separated)
        $parsedIds = [];
        if (is_array($rawParamIds)) {
            $parsedIds = $rawParamIds;
        } elseif (is_string($rawParamIds) && trim($rawParamIds) !== '') {
            $decoded = json_decode($rawParamIds, true);
            $parsedIds = is_array($decoded) ? $decoded : explode(',', $rawParamIds);
        }
        $selectedIds = [];
        foreach ($parsedIds as $pidVal) {
            $idInt = (int)$pidVal;
            if ($idInt > 0 && !in_array($idInt, $selectedIds, true)) {
                $selectedIds[] = $idInt;
            }
        }
        if (empty($selectedIds)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Pilih minimal 1 parameter yang ingin dipindahkan!']);
        }

        $allParams = $this->formParamModel
            ->where('revision_id', $revisionId)
            ->orderBy('urutan', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        if (empty($allParams)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Belum ada parameter pada revisi ini!']);
        }

        // Bangun peta relasi pohon & identifikasi blok Sub-Matriks
        $byId                    = [];
        $allChildrenByParent     = [];
        $nonGridChildrenByParent = [];
        $gridKidsByParent        = [];
        $maxTblIdx               = 1;

        foreach ($allParams as $row) {
            $id  = (int)$row['id'];
            $pid = !empty($row['parent_id']) ? (int)$row['parent_id'] : 0;
            $tEx = !empty($row['table_index']) ? (int)$row['table_index'] : 1;
            if ($tEx > $maxTblIdx) {
                $maxTblIdx = $tEx;
            }
            $byId[$id] = $row;
            $allChildrenByParent[$pid][] = $row;
            if (trim((string)($row['posisi_grid'] ?? '')) !== '') {
                $gridKidsByParent[$pid][] = $row;
            } else {
                $nonGridChildrenByParent[$pid][] = $row;
            }
        }

        $subMatrixIds = [];
        $markSubMatrix = function (int $nid) use (&$markSubMatrix, &$subMatrixIds, $allChildrenByParent): void {
            $subMatrixIds[$nid] = true;
            foreach ($allChildrenByParent[$nid] ?? [] as $ch) {
                $markSubMatrix((int)$ch['id']);
            }
        };
        foreach ($allParams as $row) {
            if (!empty($row['matrix_config'])) {
                $markSubMatrix((int)$row['id']);
            }
        }

        // Saring hanya ID valid non-grid pada revisi ini
        $validSelected = [];
        foreach ($selectedIds as $sid) {
            if (!isset($byId[$sid])) {
                continue;
            }
            if (trim((string)($byId[$sid]['posisi_grid'] ?? '')) !== '') {
                continue;
            }
            $validSelected[] = $sid;
        }
        if (empty($validSelected)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Parameter yang dipilih tidak ditemukan pada revisi ini!']);
        }

        // Deduplikasi ancestor/descendant: jika induk & anak sama-sama dicentang, cukup pindahkan induknya (anak ikut otomatis)
        $validSelectedSet = array_flip($validSelected);
        $topSelectedIds   = [];
        foreach ($validSelected as $sid) {
            $hasSelectedAncestor = false;
            $cursor = !empty($byId[$sid]['parent_id']) ? (int)$byId[$sid]['parent_id'] : 0;
            $guard  = 0;
            while ($cursor > 0 && isset($byId[$cursor]) && $guard < 60) {
                if (isset($validSelectedSet[$cursor])) {
                    $hasSelectedAncestor = true;
                    break;
                }
                $cursor = !empty($byId[$cursor]['parent_id']) ? (int)$byId[$cursor]['parent_id'] : 0;
                $guard++;
            }
            if (!$hasSelectedAncestor) {
                $topSelectedIds[] = $sid;
            }
        }

        // Kumpulkan seluruh ID subtree (termasuk anak, cucu, dan sel posisi_grid)
        $allMovedIds      = [];
        $allMovedSet      = [];
        $movedSourceTables = [];
        $collectAll = function (int $nid) use (&$collectAll, &$allMovedIds, &$allMovedSet, &$movedSourceTables, $byId, $allChildrenByParent): void {
            if (isset($allMovedSet[$nid])) {
                return;
            }
            $allMovedSet[$nid] = true;
            $allMovedIds[]     = $nid;
            $tSrc = !empty($byId[$nid]['table_index']) ? (int)$byId[$nid]['table_index'] : 1;
            $movedSourceTables[$tSrc] = true;
            foreach ($allChildrenByParent[$nid] ?? [] as $ch) {
                $collectAll((int)$ch['id']);
            }
        };
        foreach ($topSelectedIds as $topId) {
            $collectAll($topId);
        }

        // Tentukan tabel tujuan & validasi induk tujuan (jika dipilih)
        $isBrandNewTable = false;
        $targetTableIdx  = 0;
        if ($targetParentId !== null && $targetParentId > 0) {
            if (!isset($byId[$targetParentId]) || trim((string)($byId[$targetParentId]['posisi_grid'] ?? '')) !== '') {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Grup induk tujuan tidak ditemukan!']);
            }
            if (isset($allMovedSet[$targetParentId])) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Induk tujuan tidak boleh berasal dari parameter yang sedang dipindahkan atau sub-parameternya!']);
            }
            if (!empty($subMatrixIds[$targetParentId])) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Tidak dapat memindahkan parameter ke dalam blok Sub-Matriks!']);
            }
            $tpRow = $byId[$targetParentId];
            $tpHasColDb = trim((string)($tpRow['kolom_db'] ?? '')) !== '';
            $tpHasGrid  = !empty($gridKidsByParent[$targetParentId]);
            if ($tpHasColDb || $tpHasGrid) {
                return $this->response->setJSON([
                    'status'  => 'error',
                    'message' => "Parameter '{$tpRow['nama_parameter']}' adalah kolom input langsung, bukan Grup Header. Pilih Grup Header atau Root Tabel sebagai tujuan."
                ]);
            }
            $targetTableIdx = !empty($tpRow['table_index']) ? (int)$tpRow['table_index'] : 1;
        } else {
            $targetParentId = null;
            if ($targetTableRaw === '__NEW__') {
                $isBrandNewTable = true;
                $targetTableIdx  = $maxTblIdx + 1;
            } elseif ($targetTableRaw !== '' && is_numeric($targetTableRaw) && (int)$targetTableRaw >= 1) {
                $targetTableIdx = (int)$targetTableRaw;
            } else {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Pilih tabel tujuan yang valid!']);
            }
        }

        // Cegah no-op jika semua parameter terpilih sudah berada di tabel & induk tujuan yang sama
        $allAlreadyAtTarget = true;
        foreach ($topSelectedIds as $topId) {
            $curT = !empty($byId[$topId]['table_index']) ? (int)$byId[$topId]['table_index'] : 1;
            $curP = !empty($byId[$topId]['parent_id']) ? (int)$byId[$topId]['parent_id'] : null;
            if ($curT !== $targetTableIdx || $curP !== $targetParentId) {
                $allAlreadyAtTarget = false;
                break;
            }
        }
        if ($allAlreadyAtTarget) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Semua parameter yang dipilih sudah berada di tabel dan posisi induk tujuan tersebut.'
            ]);
        }

        // Analisa tipe tabel tujuan (hanya dari parameter yang BUKAN sedang dipindahkan)
        $targetExistingParams = [];
        $targetGridRows       = [];
        $targetGridHeader     = '';
        $targetHasSuffixMode  = false;
        $occupiedColsOutside  = [];
        $occupiedBaseOutside  = [];

        foreach ($allParams as $row) {
            $id = (int)$row['id'];
            if (isset($allMovedSet[$id])) {
                continue;
            }
            $colNorm = $this->normalizeKolomDb((string)($row['kolom_db'] ?? ''));
            if ($colNorm !== '') {
                $occupiedColsOutside[$colNorm] = true;
                if (preg_match('/^(par\d+)[a-z]?$/i', $colNorm, $mB)) {
                    $occupiedBaseOutside[strtolower($mB[1])] = true;
                }
            }
            $tEx = !empty($row['table_index']) ? (int)$row['table_index'] : 1;
            if ($tEx === $targetTableIdx) {
                $targetExistingParams[] = $row;
                if (trim((string)($row['posisi_grid'] ?? '')) !== '' && empty($subMatrixIds[$id])) {
                    $gLbl = trim((string)$row['posisi_grid']);
                    if (!in_array($gLbl, $targetGridRows, true)) {
                        $targetGridRows[] = $gLbl;
                    }
                    if ($targetGridHeader === '' && trim((string)($row['standar_nilai'] ?? '')) !== '') {
                        $targetGridHeader = trim((string)$row['standar_nilai']);
                    }
                    if (!empty($row['kolom_db']) && preg_match('/^par\d+[a-z]$/i', trim((string)$row['kolom_db']))) {
                        $targetHasSuffixMode = true;
                    }
                }
            }
        }
        if ($targetGridHeader === '') {
            $targetGridHeader = ($katForm === 'foregoing') ? 'Pos' : 'Sample / Label';
        }

        // Identifikasi kolom daun pada subtree yang dipindahkan (non-grid, non-submatrix, tanpa anak non-grid)
        $movedHeaderLeaves = [];
        $movedHasMatrix    = false;
        $collectMovedLeaves = function (int $nid) use (&$collectMovedLeaves, &$movedHeaderLeaves, &$movedHasMatrix, $byId, $nonGridChildrenByParent, $gridKidsByParent, $subMatrixIds): void {
            if (!isset($byId[$nid]) || !empty($subMatrixIds[$nid])) {
                return;
            }
            $row = $byId[$nid];
            if (trim((string)($row['posisi_grid'] ?? '')) !== '') {
                return;
            }
            $kids = $nonGridChildrenByParent[$nid] ?? [];
            if (!empty($kids)) {
                foreach ($kids as $ch) {
                    $collectMovedLeaves((int)$ch['id']);
                }
            } else {
                $movedHeaderLeaves[] = $row;
                if (!empty($gridKidsByParent[$nid])) {
                    $movedHasMatrix = true;
                }
            }
        };
        foreach ($topSelectedIds as $topId) {
            $collectMovedLeaves($topId);
        }

        // Tentukan urutan berikutnya pada lokasi tujuan
        $maxUrutanAtTarget = 0;
        foreach ($targetExistingParams as $te) {
            $tePid = !empty($te['parent_id']) ? (int)$te['parent_id'] : null;
            if ($tePid === $targetParentId && trim((string)($te['posisi_grid'] ?? '')) === '') {
                $u = (int)($te['urutan'] ?? 0);
                if ($u > $maxUrutanAtTarget) {
                    $maxUrutanAtTarget = $u;
                }
            }
        }

        $this->allocatedParNums = [];
        $adaptedMode = 'none';

        $db = \Config\Database::connect();
        $db->transBegin();
        try {
            // 1. Pindahkan node-node utama terpilih ke tabel & induk tujuan
            $nextUrutan = $maxUrutanAtTarget + 1;
            foreach ($topSelectedIds as $topId) {
                $this->formParamModel->protect(false)->update($topId, [
                    'parent_id'   => $targetParentId,
                    'table_index' => $targetTableIdx,
                    'urutan'      => $nextUrutan++,
                ]);
            }

            // 2. Perbarui table_index seluruh keturunan (anak, cucu, sel grid) secara serentak
            $descendantIds = array_values(array_diff($allMovedIds, $topSelectedIds));
            if (!empty($descendantIds)) {
                $this->formParamModel->protect(false)
                    ->whereIn('id', $descendantIds)
                    ->set(['table_index' => $targetTableIdx])
                    ->update();
            }

            // 3. Adaptasi cerdas lintas tipe tabel (hanya jika pindah ke tabel eksisting yang sudah berisi parameter!)
            if (!$isBrandNewTable && !empty($targetExistingParams) && !empty($movedHeaderLeaves)) {
                if (!empty($targetGridRows)) {
                    // Tujuan adalah Matriks Grid 2D -> selaraskan baris posisi_grid daun yang dipindahkan
                    $colCodeMode   = $targetHasSuffixMode ? 'suffix' : 'sequential';
                    $usedBasePars  = $occupiedBaseOutside;
                    $usedExactCols = $occupiedColsOutside;
                    $anyConverted  = false;

                    foreach ($movedHeaderLeaves as $leafIdx => $leaf) {
                        $leafId       = (int)$leaf['id'];
                        $existingKids = $gridKidsByParent[$leafId] ?? [];
                        $isPureStatic = (($leaf['tipe_input'] ?? '') === 'header_only' && trim((string)($leaf['kolom_db'] ?? '')) === '' && empty($existingKids));
                        if ($isPureStatic) {
                            continue;
                        }

                        // Cek apakah leaf ini sudah persis sama baris matriksnya dengan tabel tujuan
                        $existingRowNames = array_map(static fn($ek) => trim((string)$ek['posisi_grid']), $existingKids);
                        if (!empty($existingKids) && $existingRowNames === $targetGridRows) {
                            foreach ($existingKids as $ek) {
                                $this->formParamModel->protect(false)->update((int)$ek['id'], [
                                    'table_index'   => $targetTableIdx,
                                    'standar_nilai' => $targetGridHeader,
                                ]);
                                $ekCol = $this->normalizeKolomDb((string)($ek['kolom_db'] ?? ''));
                                if ($ekCol !== '') {
                                    $usedExactCols[$ekCol] = true;
                                    if (preg_match('/^(par\d+)[a-z]?$/i', $ekCol, $mB)) {
                                        $usedBasePars[strtolower($mB[1])] = true;
                                    }
                                }
                            }
                            continue;
                        }

                        $anyConverted  = true;
                        $existingByKey = [];
                        foreach ($existingKids as $ek) {
                            $existingByKey[strtolower(trim((string)$ek['posisi_grid']))] = $ek;
                        }
                        $tpl = $existingKids[0] ?? $leaf;

                        $basePar = '';
                        if ($colCodeMode === 'suffix') {
                            foreach ($existingKids as $ek) {
                                if (!empty($ek['kolom_db']) && preg_match('/^(par\d+)[a-z]?$/i', trim((string)$ek['kolom_db']), $mBp)) {
                                    $basePar = $this->normalizeKolomDb($mBp[1]);
                                    break;
                                }
                            }
                            if ($basePar === '' && !empty($leaf['kolom_db']) && preg_match('/^(par\d+)[a-z]?$/i', trim((string)$leaf['kolom_db']), $mBp)) {
                                $basePar = $this->normalizeKolomDb($mBp[1]);
                            }
                            if ($basePar === '' || isset($usedBasePars[$basePar])) {
                                $basePar = $this->generateNextParCode($revisionId);
                            }
                            $usedBasePars[$basePar] = true;
                            if (preg_match('/^par(\d+)/i', $basePar, $mNum)) {
                                $this->allocatedParNums[] = (int)$mNum[1];
                            }
                        }

                        $keptKidIds = [];
                        foreach ($targetGridRows as $rIdx => $rowName) {
                            $rKey     = strtolower($rowName);
                            $existRow = $existingByKey[$rKey] ?? null;

                            if ($colCodeMode === 'suffix') {
                                $cellColDb = $basePar . chr(97 + $rIdx);
                            } else {
                                $candSeq = '';
                                if ($existRow && !empty($existRow['kolom_db']) && !preg_match('/^par\d+[a-z]$/i', trim((string)$existRow['kolom_db']))) {
                                    $candSeq = $this->normalizeKolomDb((string)$existRow['kolom_db']);
                                } elseif ($rIdx === 0 && !empty($leaf['kolom_db']) && !preg_match('/^par\d+[a-z]$/i', trim((string)$leaf['kolom_db']))) {
                                    $candSeq = $this->normalizeKolomDb((string)$leaf['kolom_db']);
                                }
                                if ($candSeq === '' || isset($usedExactCols[$candSeq])) {
                                    $candSeq = $this->generateNextParCode($revisionId);
                                }
                                $cellColDb = $candSeq;
                            }
                            $usedExactCols[strtolower($cellColDb)] = true;
                            $urutanCell = 1000 + ($leafIdx * 100) + $rIdx;

                            if ($existRow) {
                                $this->formParamModel->protect(false)->update((int)$existRow['id'], [
                                    'table_index'    => $targetTableIdx,
                                    'nama_parameter' => $rowName,
                                    'posisi_grid'    => $rowName,
                                    'standar_nilai'  => $targetGridHeader,
                                    'kolom_db'       => $cellColDb,
                                    'urutan'         => $urutanCell,
                                ]);
                                $keptKidIds[] = (int)$existRow['id'];
                            } else {
                                $this->formParamModel->protect(false)->insert([
                                    'revision_id'     => $revisionId,
                                    'parent_id'       => $leafId,
                                    'table_index'     => $targetTableIdx,
                                    'nama_parameter'  => $rowName,
                                    'posisi_grid'     => $rowName,
                                    'standar_nilai'   => $targetGridHeader,
                                    'kolom_db'        => $cellColDb,
                                    'tipe_input'      => !empty($tpl['tipe_input']) && $tpl['tipe_input'] !== 'header_only' ? $tpl['tipe_input'] : 'number',
                                    'batas_min'       => $tpl['batas_min'] ?? null,
                                    'batas_max'       => $tpl['batas_max'] ?? null,
                                    'satuan_opsi'     => $tpl['satuan_opsi'] ?? null,
                                    'is_readonly'     => (int)($tpl['is_readonly'] ?? 0),
                                    'is_required'     => (int)($tpl['is_required'] ?? 0),
                                    'is_exclusive'    => (int)($tpl['is_exclusive'] ?? 0),
                                    'rumus_otomatis'  => $tpl['rumus_otomatis'] ?? null,
                                    'opsi_dropdown'   => $tpl['opsi_dropdown'] ?? null,
                                    'step_value'      => !empty($tpl['step_value']) ? $tpl['step_value'] : 'any',
                                    'rentang_ganda'   => $tpl['rentang_ganda'] ?? null,
                                    'target_evaluasi' => $tpl['target_evaluasi'] ?? null,
                                    'shift_rule'      => $tpl['shift_rule'] ?? null,
                                    'urutan'          => $urutanCell,
                                ]);
                                $keptKidIds[] = (int)$this->formParamModel->getInsertID();
                            }
                        }

                        foreach ($existingKids as $ek) {
                            if (!in_array((int)$ek['id'], $keptKidIds, true)) {
                                $this->formParamModel->delete((int)$ek['id']);
                            }
                        }

                        $this->formParamModel->protect(false)->update($leafId, [
                            'kolom_db'       => null,
                            'tipe_input'     => null,
                            'batas_min'      => null,
                            'batas_max'      => null,
                            'rumus_otomatis' => null,
                            'is_readonly'    => 0,
                            'is_required'    => 0,
                        ]);
                    }
                    if ($anyConverted) {
                        $adaptedMode = 'to_matrix';
                    }
                } elseif ($movedHasMatrix) {
                    // Tujuan adalah Mendatar 1 Baris, sedangkan parameter yang dipindahkan berasal dari Matriks 2D -> ringkas ke 1 baris
                    $usedColsNow = $occupiedColsOutside;
                    foreach ($movedHeaderLeaves as $leaf) {
                        $leafId   = (int)$leaf['id'];
                        $gridKids = $gridKidsByParent[$leafId] ?? [];
                        if (empty($gridKids)) {
                            $existingCol = $this->normalizeKolomDb((string)($leaf['kolom_db'] ?? ''));
                            if ($existingCol !== '') {
                                $usedColsNow[$existingCol] = true;
                            }
                            continue;
                        }

                        $tpl = $gridKids[0];
                        $candidateCol = trim((string)($tpl['kolom_db'] ?? ''));
                        if (preg_match('/^(par\d+)[a-z]$/i', $candidateCol, $mClean)) {
                            $candidateCol = $this->normalizeKolomDb($mClean[1]);
                        } else {
                            $candidateCol = $this->normalizeKolomDb($candidateCol);
                        }
                        if ($candidateCol === '' || isset($usedColsNow[$candidateCol])) {
                            $candidateCol = $this->generateNextParCode($revisionId);
                        }
                        $usedColsNow[$candidateCol] = true;

                        $this->formParamModel->protect(false)->update($leafId, [
                            'kolom_db'        => $candidateCol,
                            'tipe_input'      => !empty($tpl['tipe_input']) ? $tpl['tipe_input'] : 'number',
                            'batas_min'       => $tpl['batas_min'] ?? null,
                            'batas_max'       => $tpl['batas_max'] ?? null,
                            'satuan_opsi'     => $tpl['satuan_opsi'] ?? null,
                            'is_readonly'     => (int)($tpl['is_readonly'] ?? 0),
                            'is_required'     => (int)($tpl['is_required'] ?? 0),
                            'is_exclusive'    => (int)($tpl['is_exclusive'] ?? 0),
                            'rumus_otomatis'  => $tpl['rumus_otomatis'] ?? null,
                            'opsi_dropdown'   => $tpl['opsi_dropdown'] ?? null,
                            'step_value'      => !empty($tpl['step_value']) ? $tpl['step_value'] : 'any',
                            'rentang_ganda'   => $tpl['rentang_ganda'] ?? null,
                            'target_evaluasi' => $tpl['target_evaluasi'] ?? null,
                            'shift_rule'      => $tpl['shift_rule'] ?? null,
                        ]);

                        $kidIds = array_map(static fn($k) => (int)$k['id'], $gridKids);
                        $this->formParamModel->whereIn('id', $kidIds)->delete();
                    }
                    $adaptedMode = 'to_horizontal';
                }
            }

            // 4. Perbarui layout_mode & bersihkan stacked_tables untuk tabel asal yang kini kosong
            $refreshInfo = $this->refreshRevisionAfterTableChange($revisionId, $revRow, array_keys($movedSourceTables));

            if ($db->transStatus() === false) {
                $db->transRollback();
                return $this->response->setJSON([
                    'status'  => 'error',
                    'message' => 'Transaksi database gagal saat memindahkan parameter.'
                ]);
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Gagal memindahkan parameter: ' . $e->getMessage()
            ]);
        }

        $movedNames = array_map(static fn($id) => $byId[$id]['nama_parameter'] ?? ('ID ' . $id), $topSelectedIds);
        $previewNames = implode(', ', array_slice($movedNames, 0, 5));
        if (count($movedNames) > 5) {
            $previewNames .= ' (+' . (count($movedNames) - 5) . ' lainnya)';
        }

        $targetDesc = "Tabel {$targetTableIdx}" . ($isBrandNewTable ? ' (Tabel Baru)' : '');
        if ($targetParentId && isset($byId[$targetParentId])) {
            $targetDesc .= " di bawah grup '{$byId[$targetParentId]['nama_parameter']}'";
        }
        $adaptNote = '';
        if ($adaptedMode === 'to_matrix') {
            $adaptNote = ' & otomatis disesuaikan menjadi Matriks 2D (' . count($targetGridRows) . ' baris)';
        } elseif ($adaptedMode === 'to_horizontal') {
            $adaptNote = ' & otomatis diringkas menjadi Mendatar (1 Baris)';
        }

        $this->catatLog(
            'PINDAH PARAMETER ANTAR TABEL',
            "Memindahkan " . count($topSelectedIds) . " parameter ({$previewNames}) ke {$targetDesc}{$adaptNote} pada Revisi " . ($revRow['revisi'] ?? '-'),
            $revRow['process_code'] ?? ''
        );

        return $this->response->setJSON([
            'status'             => 'success',
            'moved_count'        => count($topSelectedIds),
            'total_nodes_moved'  => count($allMovedIds),
            'target_table_index' => $targetTableIdx,
            'adapted_mode'       => $adaptedMode,
            'new_layout_mode'    => $refreshInfo['layout_mode'] ?? ($revRow['layout_mode'] ?? 'standard'),
            'history_config'     => $refreshInfo['history_config'] ?? null,
            'message'            => count($topSelectedIds) . " parameter berhasil dipindahkan ke {$targetDesc}{$adaptNote}!"
        ]);
    }

    // --- FITUR EXPORT / SALIN HARD CODE PHP (TANPA MENGUBAH FILE PROJECT) ---

    public function exportHardcode()
    {
        $revisionId = (int)$this->request->getGet('revision_id');
        if (!$revisionId) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Parameter revision_id tidak ditemukan.',
            ]);
        }

        $revRow = $this->formRevModel->find($revisionId);
        if (!$revRow) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data revisi tidak ditemukan.',
            ]);
        }

        $procCode  = (string)($revRow['process_code'] ?? '');
        $rawParams = $this->formParamModel->where('revision_id', $revisionId)->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
        $treeParams = $this->buildTree($rawParams);
        $procInfo   = $this->processModel->where('process_code', $procCode)->first();

        $generator = new \App\Libraries\HardcodeGenerator();
        $result    = $generator->generateAll(
            $revRow,
            $treeParams,
            $procCode,
            (string)($procInfo['name'] ?? $procCode)
        );

        $downloadType = strtolower(trim((string)$this->request->getGet('download')));
        if ($downloadType === 'input' || $downloadType === 'history') {
            $codeContent = ($downloadType === 'input') ? $result['input_code'] : $result['history_code'];
            $fileName    = $result['filename'];

            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            header('Content-Type: application/octet-stream; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $fileName . '"');
            header('Pragma: no-cache');
            header('Expires: 0');
            echo $codeContent;
            exit();
        }

        return $this->response->setJSON(array_merge(['status' => 'success'], $result));
    }

    // --- FITUR IMPORT & EXPORT CSV UNTUK REGENERASI REVISI PARAMETER ---

    public function exportCsv()
    {
        $revisionId = (int)$this->request->getGet('revision_id');
        if (!$revisionId) {
            return redirect()->to(base_url('form-builder'));
        }

        $revRow = $this->formRevModel->find($revisionId);
        if (!$revRow) {
            return redirect()->to(base_url('form-builder'));
        }

        $procCode = $revRow['process_code'] ?? 'FORM';
        $revNum   = str_pad((string)($revRow['revisi'] ?? '0'), 2, '0', STR_PAD_LEFT);
        $filename = "parameters_{$procCode}_rev{$revNum}.csv";

        $params = $this->formParamModel->where('revision_id', $revisionId)->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();

        $idToUrutan = [];
        foreach ($params as $p) {
            $idToUrutan[$p['id']] = $p['urutan'];
        }

        $headers = [
            'table_index',
            'urutan',
            'parent_urutan',
            'nama_parameter',
            'kolom_db',
            'tipe_input',
            'standar_nilai',
            'batas_min',
            'batas_max',
            'step_value',
            'rentang_ganda',
            'satuan_opsi',
            'opsi_dropdown',
            'target_evaluasi',
            'rumus_otomatis',
            'posisi_grid',
            'is_readonly',
            'is_required',
            'is_exclusive',
            'shift_rule',
            'matrix_config'
        ];

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');
        // Tambahkan UTF-8 BOM agar Excel menampilkan simbol dengan benar (✔, ✖, θ, μm)
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        fputcsv($output, $headers);

        if (!empty($params)) {
            foreach ($params as $p) {
                $parentUrutan = (!empty($p['parent_id']) && isset($idToUrutan[$p['parent_id']])) ? $idToUrutan[$p['parent_id']] : '';

                $rumusStr = '';
                if (!empty($p['rumus_otomatis'])) {
                    $rDecoded = is_string($p['rumus_otomatis']) ? json_decode($p['rumus_otomatis'], true) : $p['rumus_otomatis'];
                    if (is_array($rDecoded) && isset($rDecoded['type'])) {
                        $rumusStr = $rDecoded['type'] . ':' . ($rDecoded['in_col'] ?? '') . ',' . ($rDecoded['out_col'] ?? '');
                    } else {
                        $rumusStr = is_string($p['rumus_otomatis']) ? $p['rumus_otomatis'] : json_encode($p['rumus_otomatis']);
                    }
                }

                $satuanStr = '';
                if (!empty($p['satuan_opsi'])) {
                    $satuanStr = is_string($p['satuan_opsi']) ? $p['satuan_opsi'] : json_encode($p['satuan_opsi']);
                }

                $row = [
                    $p['table_index'] ?? 1,
                    $p['urutan'],
                    $parentUrutan,
                    $p['nama_parameter'],
                    $p['kolom_db'] ?? '',
                    $p['tipe_input'] ?? '',
                    $p['standar_nilai'] ?? '',
                    $p['batas_min'] !== null ? $p['batas_min'] : '',
                    $p['batas_max'] !== null ? $p['batas_max'] : '',
                    $p['step_value'] ?? 'any',
                    $p['rentang_ganda'] ?? '',
                    $satuanStr,
                    $p['opsi_dropdown'] ?? '',
                    $p['target_evaluasi'] ?? '',
                    $rumusStr,
                    $p['posisi_grid'] ?? '',
                    $p['is_readonly'] ? '1' : '0',
                    !empty($p['is_required']) ? '1' : '0',
                    $p['is_exclusive'] ? '1' : '0',
                    $p['shift_rule'] ?? 'all',
                    !empty($p['matrix_config']) ? (is_string($p['matrix_config']) ? $p['matrix_config'] : json_encode($p['matrix_config'], JSON_UNESCAPED_UNICODE)) : ''
                ];
                fputcsv($output, $row);
            }
        } else {
            fputcsv($output, ['1', '1', '', 'Quantity', '', '', '', '', '', 'any', '', '', '', '', '', '', '0', '0', '0', 'all']);
            fputcsv($output, ['1', '2', '1', 'IN', 'par013', 'number', '', '0', '', '1', '', '', '', '', '', '', '0', '1', '0', 'all']);
            fputcsv($output, ['1', '3', '1', 'OUT', 'par014', 'number', '', '0', '', '1', '', '', '', '', '', '', '0', '1', '0', 'all']);
            fputcsv($output, ['1', '4', '1', 'NG', 'par015', 'number', '', '', '', '1', '', '', '', '', 'ng:par013,par014', '', '1', '0', '0', 'all']);
            fputcsv($output, ['1', '5', '1', 'Yield (%)', 'par016', 'number', '', '', '', '0.01', '', '', '', '', 'yield:par013,par014', '', '1', '0', '0', 'all']);
            fputcsv($output, ['1', '6', '', 'Start up Check Item', 'par002', 'dropdown_ok_ng', 'Check Condition', '', '', 'any', '', '', '', '', '', '', '0', '1', '0', 'shift_a']);
        }

        fclose($output);
        exit;
    }

    /**
     * Tahap 1 Smart Import: Analisis & Preview isi file upload (.csv, .xlsx, .xls, .pdf) sebelum disimpan ke DB.
     */
    public function parseUpload()
    {
        $revisionId = (int)$this->request->getPost('revision_id');
        if (!$revisionId) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Revision ID tidak valid!']);
        }

        $revRow = $this->formRevModel->find($revisionId);
        if (!$revRow) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Dokumen revisi tidak ditemukan!']);
        }

        $file = $this->request->getFile('upload_file') ?: $this->request->getFile('csv_file');
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'File tidak valid atau gagal diupload!']);
        }

        $ext = strtolower($file->getClientExtension() ?: pathinfo($file->getClientName(), PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'txt', 'xlsx', 'xls', 'ods', 'pdf'], true)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Format file harus berupa CSV (.csv), Excel (.xlsx / .xls), atau PDF (.pdf)!']);
        }

        try {
            $importer = new \App\Libraries\SmartFormImporter();
            $parsed   = $importer->parseUploadedFile(
                $file->getTempName(),
                $ext,
                (string)($revRow['kategori_form'] ?: 'startup')
            );

            if (empty($parsed['items'])) {
                return $this->response->setJSON([
                    'status'  => 'error',
                    'message' => 'Tidak ditemukan baris parameter yang dapat diekstrak dari file tersebut.',
                ]);
            }

            return $this->response->setJSON([
                'status'          => 'success',
                'filename'        => $file->getClientName(),
                'format_detected' => $parsed['format_detected'],
                'source_type'     => $parsed['source_type'],
                'items'           => $parsed['items'],
                'catatan_sop'     => $parsed['catatan_sop'],
                'preset_config'   => $parsed['preset_config'],
            ]);
        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Tahap 2 Smart Import: Simpan hasil Preview/Edit parameter dari Wizard ke database Form Builder.
     */
    public function applyParsedUpload()
    {
        $revisionId = (int)$this->request->getPost('revision_id');
        $importMode = (string)($this->request->getPost('import_mode') ?: 'replace');
        $itemsJson  = (string)$this->request->getPost('items_json');
        $catatanSop = $this->request->getPost('catatan_sop');
        $presetJson = (string)$this->request->getPost('preset_config');

        if (!$revisionId) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Revision ID tidak valid!']);
        }

        $revRow = $this->formRevModel->find($revisionId);
        if (!$revRow) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Dokumen revisi tidak ditemukan!']);
        }

        $items = json_decode($itemsJson, true);
        if (!is_array($items) || empty($items)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Daftar parameter hasil preview kosong atau tidak valid!']);
        }

        $presetConfig = ($presetJson !== '') ? json_decode($presetJson, true) : null;
        return $this->persistImportedItems($revRow, $importMode, $items, $catatanSop, is_array($presetConfig) ? $presetConfig : null);
    }

    /**
     * Endpoint Import Langsung (kompatibel penuh dengan CSV, Excel, maupun PDF baik Template maupun Dokumen Pabrik).
     */
    public function importCsv()
    {
        $revisionId = (int)$this->request->getPost('revision_id');
        $importMode = (string)($this->request->getPost('import_mode') ?: 'replace');

        if (!$revisionId) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Revision ID tidak valid!']);
        }

        $revRow = $this->formRevModel->find($revisionId);
        if (!$revRow) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Dokumen revisi tidak ditemukan!']);
        }

        $file = $this->request->getFile('csv_file') ?: $this->request->getFile('upload_file');
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'File upload tidak valid!']);
        }

        $ext = strtolower($file->getClientExtension() ?: pathinfo($file->getClientName(), PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'txt', 'xlsx', 'xls', 'ods', 'pdf'], true)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Format file harus berupa .csv, .xlsx, .xls, atau .pdf!']);
        }

        try {
            $importer = new \App\Libraries\SmartFormImporter();
            $parsed   = $importer->parseUploadedFile(
                $file->getTempName(),
                $ext,
                (string)($revRow['kategori_form'] ?: 'startup')
            );
        } catch (\Throwable $e) {
            return $this->response->setJSON(['status' => 'error', 'message' => $e->getMessage()]);
        }

        if (empty($parsed['items'])) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Tidak ditemukan baris parameter yang valid di dalam file!']);
        }

        return $this->persistImportedItems(
            $revRow,
            $importMode,
            $parsed['items'],
            $parsed['catatan_sop'] ?? null,
            $parsed['preset_config'] ?? null
        );
    }

    private function persistImportedItems(array $revRow, string $importMode, array $items, ?string $catatanSop = null, ?array $presetConfig = null)
    {
        $revisionId = (int)$revRow['id'];

        if ($importMode === 'replace') {
            $this->formParamModel->where('revision_id', $revisionId)->delete();
        }

        $this->allocatedParNums = [];

        $startUrutan = 1;
        if ($importMode === 'append') {
            $last        = $this->formParamModel->where('revision_id', $revisionId)->orderBy('urutan', 'DESC')->first();
            $startUrutan = $last ? ((int)$last['urutan'] + 1) : 1;
        }

        // Deteksi item mana saja yang menjadi induk (direferensikan oleh parent_urutan item lain) agar induk murni tidak diberi kolom_db
        $referencedParentUrutans = [];
        foreach ($items as $itCheck) {
            $pu = trim((string)($itCheck['parent_urutan'] ?? ''));
            if ($pu !== '') {
                $referencedParentUrutans[$pu] = true;
            }
        }

        $urutanToDbId       = [];
        $urutanToKolomDb    = [];
        $urutanToShiftRule  = [];
        $nameToDbId         = [];
        $unresolvedChildren = [];
        $insertedCount      = 0;

        foreach ($items as $it) {
            $namaParam = $this->normalizeMultilineText($it['nama_parameter'] ?? '');
            if ($namaParam === '') continue;

            $csvUrutan = trim((string)($it['urutan'] ?? ''));
            if ($csvUrutan === '') {
                $csvUrutan = (string)($startUrutan + $insertedCount);
            }

            $isParentBranch = isset($referencedParentUrutans[$csvUrutan]) && empty($it['posisi_grid']);
            $parentUrutan   = trim((string)($it['parent_urutan'] ?? ''));
            $parentName     = trim((string)($it['parent_name'] ?? ''));

            $rawMatrixCfg   = $it['matrix_config'] ?? null;
            $matrixCfgJson  = null;
            if (!empty($rawMatrixCfg)) {
                $matrixCfgJson = is_array($rawMatrixCfg)
                    ? json_encode($rawMatrixCfg, JSON_UNESCAPED_UNICODE)
                    : trim((string)$rawMatrixCfg);
                if ($matrixCfgJson === '' || $matrixCfgJson === 'null') {
                    $matrixCfgJson = null;
                }
            }
            $isSubMatrixParent = ($matrixCfgJson !== null);

            $kolomDb        = ($isParentBranch || $isSubMatrixParent) ? '' : trim((string)($it['kolom_db'] ?? ''));
            $tipeInput      = $isSubMatrixParent ? 'sub_matrix' : ($isParentBranch ? '' : strtolower(trim((string)($it['tipe_input'] ?? ''))));
            $standarNilai   = $this->normalizeMultilineText($it['standar_nilai'] ?? '');
            $rawMin         = isset($it['batas_min']) && $it['batas_min'] !== '' && $it['batas_min'] !== null ? str_replace(',', '.', (string)$it['batas_min']) : '';
            $rawMax         = isset($it['batas_max']) && $it['batas_max'] !== '' && $it['batas_max'] !== null ? str_replace(',', '.', (string)$it['batas_max']) : '';
            $batasMin       = ($rawMin !== '' && is_numeric($rawMin)) ? (float)$rawMin : null;
            $batasMax       = ($rawMax !== '' && is_numeric($rawMax)) ? (float)$rawMax : null;
            $stepValue      = trim((string)($it['step_value'] ?? 'any')) ?: 'any';
            $rentangGanda   = trim((string)($it['rentang_ganda'] ?? ''));
            $satuanOpsi     = trim((string)($it['satuan_opsi'] ?? ''));
            $opsiDropdown   = trim((string)($it['opsi_dropdown'] ?? ''));
            $targetEvaluasi = trim((string)($it['target_evaluasi'] ?? ''));
            $rawRumus       = trim((string)($it['rumus_otomatis'] ?? ''));
            $posisiGrid     = !empty($it['posisi_grid']) ? trim((string)$it['posisi_grid']) : null;
            $isReadonly     = !empty($it['is_readonly']) ? 1 : 0;
            $isRequired     = !empty($it['is_required']) ? 1 : 0;
            $isExclusive    = !empty($it['is_exclusive']) ? 1 : 0;
            $shiftRule      = strtolower(trim((string)($it['shift_rule'] ?? 'all')));
            if (!in_array($shiftRule, ['all', 'split_abc', 'shift_a', 'shift_ab', 'shift_bc'], true)) {
                $shiftRule = 'all';
            }
            if ($shiftRule === 'all' && $parentUrutan !== '' && !empty($urutanToShiftRule[$parentUrutan]) && $urutanToShiftRule[$parentUrutan] !== 'all') {
                $shiftRule = $urutanToShiftRule[$parentUrutan];
            }
            $urutanToShiftRule[$csvUrutan] = $shiftRule;

            $rumusOtomatis = null;
            if ($rawRumus !== '') {
                if (stripos($rawRumus, 'ng:') === 0 || stripos($rawRumus, 'yield:') === 0) {
                    $parts = explode(':', $rawRumus, 2);
                    $fType = strtolower(trim($parts[0]));
                    $cols  = explode(',', $parts[1] ?? 'par013,par014');
                    $rumusOtomatis = json_encode([
                        'type'    => $fType,
                        'in_col'  => trim($cols[0] ?? 'par013'),
                        'out_col' => trim($cols[1] ?? 'par014'),
                    ], JSON_UNESCAPED_UNICODE);
                    $isReadonly = 1;
                } elseif (str_starts_with($rawRumus, '{')) {
                    $rumusOtomatis = $rawRumus;
                    $isReadonly    = 1;
                }
            }

            if ($satuanOpsi !== '' && !str_starts_with($satuanOpsi, '[')) {
                $unitsList = [];
                foreach (preg_split('/[|;]/', $satuanOpsi) as $tk) {
                    $uParts = explode(':', trim($tk));
                    $uName  = trim($uParts[0]);
                    if ($uName !== '') {
                        $unitsList[] = [
                            'unit' => $uName,
                            'min'  => isset($uParts[1]) && is_numeric(str_replace(',', '.', $uParts[1])) ? (float)str_replace(',', '.', $uParts[1]) : null,
                            'max'  => isset($uParts[2]) && is_numeric(str_replace(',', '.', $uParts[2])) ? (float)str_replace(',', '.', $uParts[2]) : null,
                        ];
                    }
                }
                $satuanOpsi = !empty($unitsList) ? json_encode($unitsList, JSON_UNESCAPED_UNICODE) : '';
            }

            if (!$isParentBranch && $tipeInput === '') {
                if ($batasMin !== null || $batasMax !== null || $stepValue !== 'any') {
                    $tipeInput = 'number';
                }
            }

            if ($tipeInput === 'auto_judgment') {
                $isReadonly = 1;
                if ($targetEvaluasi === '') {
                    $targetEvaluasi = '*';
                }
            }

            if (!$isParentBranch && $tipeInput !== '' && $tipeInput !== 'header_only' && $kolomDb === '') {
                try {
                    $kolomDb = $this->generateNextParCode($revisionId);
                } catch (\RuntimeException $e) {
                    return $this->response->setJSON(['status' => 'error', 'message' => $e->getMessage()]);
                }
            } elseif ($kolomDb !== '') {
                $kolomDb = $this->normalizeKolomDb($kolomDb);
                if (preg_match('/^par(\d+)/i', $kolomDb, $mAlloc)) {
                    $numAlloc = (int)$mAlloc[1];
                    if (!in_array($numAlloc, $this->allocatedParNums, true)) {
                        $this->allocatedParNums[] = $numAlloc;
                    }
                }
            }

            if ($isReadonly) {
                $isRequired = 0;
            }

            $parentId = null;
            if ($parentUrutan !== '' && isset($urutanToDbId[$parentUrutan])) {
                $parentId = $urutanToDbId[$parentUrutan];
            } elseif ($parentName !== '' && isset($nameToDbId[$parentName])) {
                $parentId = $nameToDbId[$parentName];
            }

            $currentUrutan = $startUrutan + $insertedCount;
            $rawTableIdx   = $it['table_index'] ?? 1;
            $tableIndex    = (is_numeric($rawTableIdx) && (int)$rawTableIdx > 0) ? (int)$rawTableIdx : 1;

            $this->formParamModel->protect(false)->insert([
                'revision_id'     => $revisionId,
                'parent_id'       => $parentId,
                'table_index'     => $tableIndex,
                'nama_parameter'  => $namaParam,
                'kolom_db'        => $kolomDb ?: null,
                'tipe_input'      => $tipeInput ?: null,
                'batas_min'       => $batasMin,
                'batas_max'       => $batasMax,
                'satuan_opsi'     => $satuanOpsi ?: null,
                'is_readonly'     => $isReadonly,
                'is_required'     => $isRequired,
                'shift_rule'      => $shiftRule,
                'matrix_config'   => $matrixCfgJson,
                'is_exclusive'    => $isExclusive,
                'rumus_otomatis'  => $rumusOtomatis,
                'opsi_dropdown'   => $opsiDropdown ?: null,
                'step_value'      => $stepValue,
                'rentang_ganda'   => $rentangGanda ?: null,
                'target_evaluasi' => $targetEvaluasi ?: null,
                'standar_nilai'   => $standarNilai ?: null,
                'posisi_grid'     => $posisiGrid,
                'urutan'          => $currentUrutan,
            ]);
            $insertedId = (int)$this->formParamModel->getInsertID();

            $urutanToDbId[$csvUrutan] = $insertedId;
            if ($kolomDb !== '') {
                $urutanToKolomDb[$csvUrutan] = $kolomDb;
            }
            $nameToDbId[$namaParam] = $insertedId;
            $insertedCount++;

            if (!$parentId && ($parentUrutan !== '' || $parentName !== '')) {
                $unresolvedChildren[] = [
                    'id'            => $insertedId,
                    'parent_urutan' => $parentUrutan,
                    'parent_name'   => $parentName,
                ];
            }

            if ($isExclusive && $parentId) {
                $this->formParamModel->protect(false)->update($parentId, ['is_exclusive' => 1]);
            }
        }

        foreach ($unresolvedChildren as $item) {
            $pId = null;
            if ($item['parent_urutan'] !== '' && isset($urutanToDbId[$item['parent_urutan']])) {
                $pId = $urutanToDbId[$item['parent_urutan']];
            } elseif ($item['parent_name'] !== '' && isset($nameToDbId[$item['parent_name']])) {
                $pId = $nameToDbId[$item['parent_name']];
            }
            if ($pId) {
                $this->formParamModel->protect(false)->update($item['id'], ['parent_id' => $pId]);
            }
        }

        // Update catatan_sop & preset_config (konversi rules_by_urutan -> rules berbasis kolom_db parXXX!) jika terdeteksi
        $revUpdates = [];
        if ($catatanSop !== null && trim($catatanSop) !== '') {
            $revUpdates['catatan_sop'] = trim($catatanSop);
        }
        if (!empty($presetConfig) && !empty($presetConfig['options'])) {
            $finalOptions = [];
            foreach ($presetConfig['options'] as $opt) {
                $mappedRules = $opt['rules'] ?? [];
                if (!empty($opt['rules_by_urutan']) && is_array($opt['rules_by_urutan'])) {
                    foreach ($opt['rules_by_urutan'] as $uKey => $rSpec) {
                        if (isset($urutanToKolomDb[(string)$uKey])) {
                            $mappedRules[$urutanToKolomDb[(string)$uKey]] = $rSpec;
                        }
                    }
                }
                if (!empty($opt['name'])) {
                    $finalOptions[] = [
                        'name'  => $opt['name'],
                        'rules' => $mappedRules,
                    ];
                }
            }
            if (!empty($finalOptions)) {
                $revUpdates['preset_config'] = json_encode([
                    'enabled'        => 1,
                    'category_type'  => $presetConfig['category_type'] ?? 'chip_model',
                    'label_dropdown' => $presetConfig['label_dropdown'] ?? 'Pilih Model / Tipe Chip',
                    'options'        => $finalOptions,
                ], JSON_UNESCAPED_UNICODE);
            }
        }
        if (!empty($revUpdates)) {
            $this->formRevModel->protect(false)->update($revisionId, $revUpdates);
        }

        $procCode = $revRow['process_code'] ?? '';
        $revNum   = $revRow['revisi'] ?? '-';
        $modeKet  = ($importMode === 'replace') ? 'Regenerate Total' : 'Tambah (Append)';

        $this->catatLog(
            'SMART IMPORT DOKUMEN',
            "Berhasil mengimport ({$modeKet}) {$insertedCount} item parameter pada Revisi {$revNum}",
            $procCode
        );

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => "Berhasil mengimport dan meregenerate {$insertedCount} item parameter!" . (!empty($revUpdates['preset_config']) ? ' (+ Preset Standar Varian otomatis terpasang)' : ''),
            'count'   => $insertedCount,
        ]);
    }

    // 5. AJAX Delete Parameter
    public function deleteParameter()
    {
        $id = $this->request->getPost('id');
        $param = $this->formParamModel->find($id);
        if ($param) {
            $revRow   = $this->formRevModel->find($param['revision_id']);
            $procCode = $revRow['process_code'] ?? '';
            $revNum   = $revRow['revisi'] ?? '-';
            $namaPar  = $param['nama_parameter'] ?? ('ID ' . $id);

            $all = $this->formParamModel->where('revision_id', $param['revision_id'])->findAll();
            $idsToDelete = [];
            $this->collectAllDescendantIds((int)$id, $all, $idsToDelete);
            $this->formParamModel->whereIn('id', $idsToDelete)->delete();

            $jmlHapus = count($idsToDelete);
            $this->catatLog(
                'HAPUS PARAMETER',
                "Menghapus parameter '{$namaPar}' (total {$jmlHapus} item dengan sub-bagiannya) pada Revisi {$revNum}",
                $procCode
            );
        }
        return $this->response->setJSON(['status' => 'success', 'message' => 'Parameter beserta sub-bagiannya berhasil dihapus.']);
    }

    private function collectAllDescendantIds(int $rootId, array $allParams, array &$collected)
    {
        $collected[] = $rootId;
        foreach ($allParams as $p) {
            if ((int)$p['parent_id'] === $rootId) {
                $this->collectAllDescendantIds((int)$p['id'], $allParams, $collected);
            }
        }
    }

    // --- 6. CRUD KHUSUS BARIS SAMPLE / LABEL FOREGOING (X, Y, Z, θ) ---
    public function saveMatrixRow()
    {
        $revisionId = (int)$this->request->getPost('revision_id');
        $mode       = $this->request->getPost('mode'); // 'add', 'edit', atau 'edit_header'
        $rowLabel   = trim((string)$this->request->getPost('row_label'));
        $oldLabel   = trim((string)$this->request->getPost('old_label'));
        $afterRow   = trim((string)$this->request->getPost('after_row'));

        if (!$revisionId || $rowLabel === '') {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Nama tidak boleh kosong!']);
        }

        // MODE EDIT HEADER: Ubah nama & tingkat header kolom "Sample / Label" (misal jadi "Pos" atau masuk ke Tingkat 2 di bawah Measuring)
        if ($mode === 'edit_header') {
            $revRow       = $this->formRevModel->find($revisionId);
            $procCode     = $revRow['process_code'] ?? '';
            $headerLevel  = max(0, min(5, (int)($this->request->getPost('header_level') ?? 0)));
            $tblIdxFilter = (int)($this->request->getPost('table_index') ?? 0);
            $oldRawStd    = trim((string)($this->request->getPost('old_raw_std') ?? ''));
            $isMultiGrp   = ((string)($this->request->getPost('is_multi_group') ?? '0') === '1');
            $encodedStd   = \App\Libraries\GridBlockHelper::encodeHeaderMeta($rowLabel, $headerLevel);

            // Jika multi-group (ada 2+ kolom label kiri berbeda di tabel), batasi hanya ke revisi & grup label tersebut agar tidak menimpa grup lain
            $allRevs = (!$isMultiGrp && $procCode)
                ? $this->formRevModel->where('process_code', $procCode)->findAll()
                : [['id' => $revisionId]];
            $revIds = array_column($allRevs, 'id');

            $db = \Config\Database::connect();
            $qb = $db->table('form_parameters')
                ->whereIn('revision_id', !empty($revIds) ? $revIds : [$revisionId])
                ->where('posisi_grid IS NOT NULL', null, false)
                ->where('posisi_grid !=', '')
                ->groupStart()
                    ->where('standar_nilai IS NULL', null, false)
                    ->orWhere('standar_nilai !=', \App\Libraries\GridBlockHelper::INLINE_LABEL_MARKER)
                ->groupEnd();

            if ($tblIdxFilter >= 1) {
                $qb->where('table_index', $tblIdxFilter);
            }
            if ($isMultiGrp && $oldRawStd !== '') {
                $qb->where('standar_nilai', $oldRawStd);
            }

            $qb->update(['standar_nilai' => $encodedStd]);

            $lvlInfo = ($headerLevel > 0) ? (" (Tingkat " . ($headerLevel + 1) . ")") : " (Tingkat 1 / Luar)";
            $this->catatLog(
                'EDIT HEADER FOREGOING',
                "Mengubah header kolom matriks dari '{$oldLabel}' menjadi '{$rowLabel}'{$lvlInfo} pada Revisi " . ($revRow['revisi'] ?? '-'),
                $procCode
            );

            return $this->response->setJSON([
                'status'  => 'success',
                'message' => "Kolom header berhasil diubah menjadi '{$rowLabel}'{$lvlInfo}."
            ]);
        }

        // MODE EDIT: Ganti nama baris di seluruh kolom matriks
        if ($mode === 'edit' && $oldLabel !== '') {
            $cells = $this->formParamModel
                ->where('revision_id', $revisionId)
                ->where('posisi_grid', $oldLabel)
                ->findAll();

            foreach ($cells as $c) {
                $this->formParamModel->protect(false)->update($c['id'], [
                    'nama_parameter' => $rowLabel,
                    'posisi_grid'    => $rowLabel
                ]);
            }

            $revRow = $this->formRevModel->find($revisionId);
            $this->catatLog('EDIT BARIS FOREGOING', "Mengubah nama baris matriks dari '{$oldLabel}' menjadi '{$rowLabel}' pada Revisi " . ($revRow['revisi'] ?? '-'), $revRow['process_code'] ?? '');
            return $this->response->setJSON(['status' => 'success', 'message' => "Baris '$oldLabel' berhasil diubah menjadi '$rowLabel'."]);
        }

        // MODE ADD: Tambah baris baru (misal menyelipkan baris 'Y') ke seluruh kolom matriks
        $allParams = $this->formParamModel->where('revision_id', $revisionId)->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
        $gridColumns = []; // parent_id => array of grid cells
        $gridRowNames = [];

        foreach ($allParams as $p) {
            if (!empty($p['posisi_grid']) && !empty($p['parent_id'])) {
                $pid = (int)$p['parent_id'];
                $gridColumns[$pid][] = $p;
                if (!in_array($p['posisi_grid'], $gridRowNames)) {
                    $gridRowNames[] = $p['posisi_grid'];
                }
            }
        }

        if (in_array($rowLabel, $gridRowNames)) {
            return $this->response->setJSON(['status' => 'error', 'message' => "Baris '$rowLabel' sudah ada di tabel ini!"]);
        }

        // Jika tabel Foregoing belum punya baris matriks sama sekali, jadikan semua leaf kolom sebagai induk matriks
        if (empty($gridColumns)) {
            $parentIds = array_filter(array_unique(array_column($allParams, 'parent_id')));
            foreach ($allParams as $p) {
                if (!in_array($p['id'], $parentIds)) {
                    $gridColumns[(int)$p['id']] = [];
                }
            }
        }

        // Tentukan urutan daftar baris baru
        $newRowOrder = [];
        if ($afterRow === '__FIRST__') {
            $newRowOrder[] = $rowLabel;
        }
        foreach ($gridRowNames as $rName) {
            $newRowOrder[] = $rName;
            if ($rName === $afterRow) {
                $newRowOrder[] = $rowLabel;
            }
        }
        if (!in_array($rowLabel, $newRowOrder)) {
            $newRowOrder[] = $rowLabel;
        }

        // Sisipkan sel baru di setiap kolom matriks dan rapikan urutan & akhiran huruf a, b, c, d
        $this->allocatedParNums = [];
        try {
            foreach ($gridColumns as $colParentId => $cells) {
                $templateCell = $cells[0] ?? $this->formParamModel->find($colParentId);
                $basePar = null;
                foreach ($cells as $c) {
                    if (!empty($c['kolom_db']) && preg_match('/^(par\d+)[a-z]$/i', $c['kolom_db'], $m)) {
                        $basePar = strtolower($m[1]);
                        break;
                    }
                }

                $this->formParamModel->protect(false)->insert([
                    'revision_id'    => $revisionId,
                    'parent_id'      => $colParentId,
                    'nama_parameter' => $rowLabel,
                    'kolom_db'       => $basePar ? ($basePar . 'z') : $this->generateNextParCode($revisionId),
                    'tipe_input'     => $templateCell['tipe_input'] ?: 'number',
                    'batas_min'      => $templateCell['batas_min'] ?? null,
                    'batas_max'      => $templateCell['batas_max'] ?? null,
                    'satuan_opsi'    => $templateCell['satuan_opsi'] ?? null,
                    'is_readonly'    => $templateCell['is_readonly'] ?? 0,
                    'is_required'    => $templateCell['is_required'] ?? 0,
                    'posisi_grid'    => $rowLabel,
                    'urutan'         => 999
                ]);

                // Jika kolom induk tadinya memegang kolom_db sendiri, kosongkan agar murni menjadi header kolom
                $this->formParamModel->protect(false)->update($colParentId, [
                    'kolom_db'   => null,
                    'tipe_input' => null
                ]);
            }
        } catch (\RuntimeException $e) {
            return $this->response->setJSON(['status' => 'error', 'message' => $e->getMessage()]);
        }

        // Urutkan ulang urutan & huruf suffix (a, b, c, d) sesuai urutan baris terbaru
        $this->reorderMatrixRowsInternal($revisionId, $newRowOrder);

        $revRow = $this->formRevModel->find($revisionId);
        $this->catatLog('TAMBAH BARIS FOREGOING', "Menambahkan baris matriks baru '{$rowLabel}' pada Revisi " . ($revRow['revisi'] ?? '-'), $revRow['process_code'] ?? '');

        return $this->response->setJSON(['status' => 'success', 'message' => "Baris '$rowLabel' berhasil ditambahkan!"]);
    }

    public function deleteMatrixRow()
    {
        $revisionId = (int)$this->request->getPost('revision_id');
        $rowLabel   = trim((string)$this->request->getPost('row_label'));

        if (!$revisionId || $rowLabel === '') {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Baris tidak valid!']);
        }

        $this->formParamModel
            ->where('revision_id', $revisionId)
            ->where('posisi_grid', $rowLabel)
            ->delete();

        // Rapikan kembali suffix a, b, c setelah baris dihapus
        $remaining = $this->formParamModel->where('revision_id', $revisionId)->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
        $rowOrder = [];
        foreach ($remaining as $r) {
            if (!empty($r['posisi_grid']) && !in_array($r['posisi_grid'], $rowOrder)) {
                $rowOrder[] = $r['posisi_grid'];
            }
        }
        if (!empty($rowOrder)) {
            $this->reorderMatrixRowsInternal($revisionId, $rowOrder);
        }

        $revRow = $this->formRevModel->find($revisionId);
        $this->catatLog('HAPUS BARIS FOREGOING', "Menghapus baris matriks '{$rowLabel}' pada Revisi " . ($revRow['revisi'] ?? '-'), $revRow['process_code'] ?? '');

        return $this->response->setJSON(['status' => 'success', 'message' => "Baris '$rowLabel' berhasil dihapus."]);
    }

    public function moveMatrixRow()
    {
        $revisionId = (int)$this->request->getPost('revision_id');
        $rowLabel   = trim((string)$this->request->getPost('row_label'));
        $direction  = $this->request->getPost('direction'); // 'up' atau 'down'

        $allParams = $this->formParamModel->where('revision_id', $revisionId)->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
        $rowOrder = [];
        foreach ($allParams as $p) {
            if (!empty($p['posisi_grid']) && !in_array($p['posisi_grid'], $rowOrder)) {
                $rowOrder[] = $p['posisi_grid'];
            }
        }

        $idx = array_search($rowLabel, $rowOrder);
        if ($idx !== false) {
            $targetIdx = ($direction === 'up') ? $idx - 1 : $idx + 1;
            if (isset($rowOrder[$targetIdx])) {
                $temp = $rowOrder[$idx];
                $rowOrder[$idx] = $rowOrder[$targetIdx];
                $rowOrder[$targetIdx] = $temp;
                $this->reorderMatrixRowsInternal($revisionId, $rowOrder);
            }
        }

        $revRow = $this->formRevModel->find($revisionId);
        $arah   = ($direction === 'up') ? 'ke atas' : 'ke bawah';
        $this->catatLog('GESER BARIS FOREGOING', "Menggeser posisi baris matriks '{$rowLabel}' {$arah} pada Revisi " . ($revRow['revisi'] ?? '-'), $revRow['process_code'] ?? '');
        
        return $this->response->setJSON(['status' => 'success']);
    }

    private function reorderMatrixRowsInternal(int $revisionId, array $newRowOrder)
    {
        $allParams = $this->formParamModel->where('revision_id', $revisionId)->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
        $gridColumns = [];
        foreach ($allParams as $p) {
            if (!empty($p['posisi_grid']) && !empty($p['parent_id'])) {
                $gridColumns[(int)$p['parent_id']][$p['posisi_grid']] = $p;
            }
        }

        $urutanCounter = 1000;
        foreach ($gridColumns as $colParentId => $cellMap) {
            $basePar = null;
            foreach ($cellMap as $c) {
                if (!empty($c['kolom_db']) && preg_match('/^(par\d+)[a-z]$/i', $c['kolom_db'], $m)) {
                    $basePar = strtolower($m[1]);
                    break;
                }
            }

            foreach ($newRowOrder as $rIdx => $rLabel) {
                if (isset($cellMap[$rLabel])) {
                    $cell = $cellMap[$rLabel];
                    $suffix = chr(97 + $rIdx); // a, b, c, d...
                    $updateData = ['urutan' => $urutanCounter++];
                    if ($basePar) {
                        $updateData['kolom_db'] = $basePar . $suffix;
                    }
                    $this->formParamModel->protect(false)->update($cell['id'], $updateData);
                }
            }
        }
    }

    // 7. AJAX Naik Revisi (Mengunci Data Lama & Sinkron ke Tabel Master Proses)
    public function upRevisi()
    {
        $oldRevisionId = $this->request->getPost('revision_id');
        $oldRevision   = $this->formRevModel->find($oldRevisionId);

        if (!$oldRevision) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Revisi lama tidak ditemukan!']);
        }

        $procCode      = $oldRevision['process_code'];
        $oldRevisiCode = (string)$oldRevision['revisi'];

        // Validasi 1: Hanya boleh menaikkan revisi dari Revisi Aktif Terbaru (bukan dari Mode Arsip)
        $latestRev = $this->formRevModel
            ->where('process_code', $procCode)
            ->orderBy('id', 'DESC')
            ->first();

        if (!$latestRev || (int)$latestRev['id'] !== (int)$oldRevision['id']) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Kenaikan revisi hanya diizinkan dari Revisi Aktif Terbaru (bukan dari Mode Arsip)!'
            ]);
        }

        $newRevisiCode = is_numeric($oldRevisiCode) ? ((int)$oldRevisiCode + 1) : ($oldRevisiCode . '_new');

        // Validasi 2: Pastikan nomor revisi target belum pernah terdaftar untuk proses ini
        $dupCheck = $this->formRevModel
            ->where('process_code', $procCode)
            ->where('revisi', (string)$newRevisiCode)
            ->first();
        if ($dupCheck) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => "Nomor Revisi {$newRevisiCode} sudah terdaftar untuk proses {$procCode}!"
            ]);
        }

        $db = \Config\Database::connect();
        $newRevisionId = 0;

        $db->transBegin();
        try {
            // 1. KUNCI DATA LAMA: Semua transaksi pada proses ini yang kolom revisinya masih kosong/NULL
            // langsung diberi stempel revisi lama ($oldRevisiCode) agar TIDAK BOCOR ke revisi baru!
            foreach (['startup', 'production', 'foregoing'] as $tbl) {
                if ($db->tableExists($tbl) && $db->fieldExists('revisi', $tbl)) {
                    $db->table($tbl)
                        ->where('process', $procCode)
                        ->groupStart()
                            ->where('revisi IS NULL', null, false)
                            ->orWhere('revisi', '')
                            ->orWhere('revisi', '-')
                        ->groupEnd()
                        ->update(['revisi' => $oldRevisiCode]);
                }
            }

            // 2. SINKRONKAN TABEL MASTER PROSES: Update kolom revisi (dan docno jika memiliki segmen revisi)
            $procMaster = $db->table('proses')->where('process_code', $procCode)->get()->getRowArray();
            if ($procMaster) {
                $updateProses = ['revisi' => (string)$newRevisiCode];
                if (!empty($procMaster['docno'])) {
                    $dParts = explode('-', $procMaster['docno']);
                    if (count($dParts) >= 4 && is_numeric(end($dParts))) {
                        $dParts[count($dParts) - 1] = (string)$newRevisiCode;
                        $updateProses['docno'] = implode('-', $dParts);
                    }
                }
                $db->table('proses')->where('process_code', $procCode)->update($updateProses);
            }

            // 3. Buat Revisi Baru di form_revisions (salin juga layout_mode, catatan_sop, preset_config, model_std_targets, & history_config dari revisi lama!)
            $this->formRevModel->protect(false)->insert([
                'process_code'      => $procCode,
                'revisi'            => (string)$newRevisiCode,
                'kategori_form'     => $oldRevision['kategori_form'] ?? 'production',
                'layout_mode'       => $oldRevision['layout_mode'] ?? 'standard',
                'catatan_sop'       => $oldRevision['catatan_sop'] ?? null,
                'preset_config'     => $oldRevision['preset_config'] ?? null,
                'model_std_targets' => $oldRevision['model_std_targets'] ?? null,
                'history_config'    => $oldRevision['history_config'] ?? null,
                'created_at'        => date('Y-m-d H:i:s')
            ]);
            $newRevisionId = (int)$this->formRevModel->getInsertID();
            if ($newRevisionId <= 0) {
                throw new \RuntimeException('Gagal membuat record revisi baru di form_revisions.');
            }

            // 4. Gandakan struktur parameter ke revisi baru
            $oldParameters = $this->formParamModel->where('revision_id', $oldRevisionId)->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
            $tree = $this->buildTree($oldParameters);

            $duplicateRecursive = function (array $nodes, $newParentId = null) use (&$duplicateRecursive, $newRevisionId) {
                foreach ($nodes as $node) {
                    $children = $node['children'] ?? [];
                    unset($node['id'], $node['children']);
                    $node['revision_id'] = $newRevisionId;
                    $node['parent_id']   = $newParentId;

                    $okIns = $this->formParamModel->protect(false)->insert($node);
                    $insertedId = (int)$this->formParamModel->getInsertID();
                    if ($okIns === false || $insertedId <= 0) {
                        throw new \RuntimeException('Gagal menggandakan parameter ke revisi baru.');
                    }

                    if (!empty($children)) {
                        $duplicateRecursive($children, $insertedId);
                    }
                }
            };

            $duplicateRecursive($tree, null);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi naik revisi gagal.');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'upRevisi rollback: ' . $e->getMessage());
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Gagal menaikkan revisi (seluruh perubahan dibatalkan agar data tetap konsisten).'
            ]);
        }

        $this->catatLog(
            'NAIK REVISI',
            "Menaikkan versi revisi dokumen dari Revisi {$oldRevisiCode} menjadi Revisi {$newRevisiCode} (data lama telah dikunci pada Revisi {$oldRevisiCode})",
            $procCode
        );

        return $this->response->setJSON([
            'status'          => 'success',
            'new_revision_id' => $newRevisionId,
            'new_revisi'      => (string)$newRevisiCode,
            'message'         => "Revisi berhasil dinaikkan menjadi Revisi {$newRevisiCode}. Seluruh data riwayat sebelumnya telah dikunci pada Revisi {$oldRevisiCode}."
        ]);
    }

    // =========================================================================
    // 7B. FITUR BARU UPGRADE FORM BUILDER (GESER PANAH, PREVIEW, CLONE, RESTORE)
    // =========================================================================

    /**
     * Geser urutan parameter (Kiri/Kanan atau Atas/Bawah) langsung dari Visual Builder dengan 1 klik.
     */
    public function moveParameter()
    {
        $id        = (int)$this->request->getPost('id');
        $direction = strtolower(trim((string)$this->request->getPost('direction'))); // 'prev' atau 'next'

        if (!$id || !in_array($direction, ['prev', 'next', 'up', 'down', 'left', 'right'], true)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Parameter pemindahan tidak valid!']);
        }

        $target = $this->formParamModel->find($id);
        if (!$target) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Parameter tidak ditemukan!']);
        }

        $revisionId = (int)$target['revision_id'];
        $parentId   = !empty($target['parent_id']) ? (int)$target['parent_id'] : null;
        $tableIndex = !empty($target['table_index']) ? (int)$target['table_index'] : 1;
        $revRow     = $this->formRevModel->find($revisionId);
        $isVertStartup = (strtolower(trim((string)($revRow['kategori_form'] ?? ''))) === 'startup');

        $allParams = $this->formParamModel
            ->where('revision_id', $revisionId)
            ->orderBy('urutan', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        $siblings = [];
        foreach ($allParams as $p) {
            if (!empty($p['posisi_grid'])) {
                continue;
            }
            $pParent = !empty($p['parent_id']) ? (int)$p['parent_id'] : null;
            if ($parentId !== null) {
                if ($pParent === $parentId) {
                    $siblings[] = $p;
                }
            } elseif ($isVertStartup) {
                if ($pParent === null) {
                    $siblings[] = $p;
                }
            } else {
                $pTableIdx = !empty($p['table_index']) ? (int)$p['table_index'] : 1;
                if ($pParent === null && $pTableIdx === $tableIndex) {
                    $siblings[] = $p;
                }
            }
        }

        $currIdx = null;
        foreach ($siblings as $idx => $s) {
            if ((int)$s['id'] === $id) {
                $currIdx = $idx;
                break;
            }
        }

        $isBackward = in_array($direction, ['prev', 'up', 'left'], true);
        $swapIdx    = ($currIdx !== null) ? ($isBackward ? $currIdx - 1 : $currIdx + 1) : -1;

        if ($currIdx === null || !isset($siblings[$swapIdx])) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Parameter sudah berada di posisi paling ujung.'
            ]);
        }

        $tmp                 = $siblings[$currIdx];
        $siblings[$currIdx]  = $siblings[$swapIdx];
        $siblings[$swapIdx]  = $tmp;

        foreach ($siblings as $newOrderZero => $sibRow) {
            $this->formParamModel->protect(false)->update((int)$sibRow['id'], [
                'urutan' => $newOrderZero + 1
            ]);
        }

        $arahLbl = $isBackward ? 'maju/kiri/atas' : 'mundur/kanan/bawah';
        $this->catatLog(
            'GESER PARAMETER',
            "Menggeser urutan parameter '{$target['nama_parameter']}' ke {$arahLbl} pada Revisi " . ($revRow['revisi'] ?? '-'),
            $revRow['process_code'] ?? ''
        );

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'Urutan parameter berhasil diperbarui.'
        ]);
    }

    /**
     * Live Preview: Merender simulasi interaktif Form Input Operator & Tabel History secara instan.
     */
    public function previewForm()
    {
        $revisionId = (int)$this->request->getGet('revision_id');
        if (!$revisionId) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Revision ID tidak valid!']);
        }

        $revision = $this->formRevModel->find($revisionId);
        if (!$revision) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Data revisi tidak ditemukan!']);
        }

        $processCode  = (string)($revision['process_code'] ?? 'preview');
        $kategoriForm = (string)($revision['kategori_form'] ?: 'production');
        $rawParams    = $this->formParamModel->where('revision_id', $revisionId)->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
        $treeParams   = $this->buildTree($rawParams);

        $maxTableDepth = 0;
        foreach ($treeParams as $node) {
            $d = $this->calculateDepth($node);
            if ($d > $maxTableDepth) {
                $maxTableDepth = $d;
            }
        }

        $procInfo    = $this->processModel->where('process_code', $processCode)->first();
        $processName = $procInfo['name'] ?? strtoupper($processCode);
        $devCode     = trim((string)($procInfo['device'] ?? (explode('-', $processCode)[0] ?? '')));
        $namaProduk  = strtoupper($devCode);
        if ($devCode !== '') {
            $devRow = \Config\Database::connect()->table('device')->where('code', $devCode)->get()->getRowArray();
            if (!empty($devRow['name'])) {
                $namaProduk = (string)$devRow['name'];
            }
        }
        $noDok = trim((string)($procInfo['docno'] ?? '-'));

        // 1. Render HTML Form Input Operator (gunakan ID unik _preview agar JS validasi aktif tanpa bentrok DOM)
        $inputHtml = view('form_input_dynamic', [
            'process_code'  => $processCode . '_preview',
            'process_name'  => $processName,
            'revision'      => $revision,
            'kategori_form' => $kategoriForm,
            'treeParams'    => $treeParams,
            'maxTableDepth' => max(1, $maxTableDepth),
            'alldata'       => null,
            'number'        => null,
        ]);

        // 2. Bangun data contoh realistis (dummy sample) untuk simulasi Tabel History
        $sampleRows = $this->buildSampleHistoryRows($rawParams, $revision, $kategoriForm);
        $revLabel   = str_pad((string)($revision['revisi'] ?? '0'), 2, '0', STR_PAD_LEFT);

        $titlePrefix = ($kategoriForm === 'production')
            ? 'PRODUCTION PROCESS CONTROL SHEET '
            : (($kategoriForm === 'foregoing') ? 'FOREGOING CHECK SHEET ' : 'START UP CHECK SHEET ');
        $judulProses = (stripos($processName, 'SHEET') !== false) ? $processName : ($titlePrefix . $processName);

        $histCfgPrev  = \App\Libraries\StartupHistoryConfig::resolve($revision, $kategoriForm);
        $mpPrev       = \App\Libraries\StartupHistoryConfig::normalizeMultiPageConfig($histCfgPrev['multi_page_config'] ?? null, $processCode);
        $tableGroups  = \App\Libraries\StartupHistoryConfig::resolveSplitTableGroups($treeParams, $histCfgPrev);
        $hasMultiPrev = \App\Libraries\StartupHistoryConfig::isMultiPageActive($histCfgPrev)
            && (count($tableGroups) > 1 || !empty($mpPrev['linked_processes']));

        $excelModeBadge = ($mpPrev['excel_mode'] === 'separate_sheet')
            ? '<span class="badge bg-info text-dark ms-2"><i class="fas fa-folder-open me-1"></i>Excel: Tab / Sheet Berbeda</span>'
            : '<span class="badge bg-warning text-dark ms-2"><i class="fas fa-file-excel me-1"></i>Excel: 1 Sheet (Atas–Bawah + Page Break)</span>';

        $validLinkedPrev = 0;
        if (!empty($mpPrev['enabled']) && !empty($mpPrev['linked_processes'])) {
            foreach ($mpPrev['linked_processes'] as $lpC) {
                $codeC = trim((string)($lpC['process_code'] ?? ''));
                if ($codeC !== '' && strcasecmp($codeC, $processCode) !== 0) {
                    $validLinkedPrev++;
                }
            }
        }
        $totalPreviewPages = count($tableGroups) + $validLinkedPrev;

        $historyPagesHtml = '';
        $pageCounter      = 0;

        foreach ($tableGroups as $tgIdx => $tg) {
            $pageCounter++;
            $domId = 'table' . $pageCounter;
            $subTree = $tg['nodes'];
            $pTitleOvr = trim((string)($tg['custom_title'] ?? ''));

            if ($hasMultiPrev) {
                $pLbl = trim((string)($tg['label'] ?? ('Hal ' . $pageCounter)));
                $historyPagesHtml .= '<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 px-3 py-2 mb-2 ' . ($pageCounter > 1 ? 'mt-4 ' : '') . 'bg-dark text-white rounded shadow-sm small">'
                    . '<div><i class="fas fa-file-alt text-warning me-1"></i> <b>Halaman ' . $pageCounter . ' dari ' . $totalPreviewPages . '</b> &mdash; ' . esc($pLbl)
                    . ' <span class="text-white-50">(Tabel ' . esc(implode('+', $tg['table_indices'])) . ' &bull; ' . esc(strtoupper($processCode)) . ')</span></div>'
                    . '<div>' . $excelModeBadge . '</div>'
                    . '</div>';
            }

            $historyPagesHtml .= view('history_table_dynamic', [
                'process_code'       => $processCode,
                'judul_proses'       => $pTitleOvr !== '' ? $pTitleOvr : $judulProses,
                'kop_title_override' => $pTitleOvr,
                'table_dom_id'       => $domId,
                'kategori_form'      => $kategoriForm,
                'revisi_label'       => $revLabel,
                'revision'           => $revision,
                'treeParams'         => $subTree,
                'alldata'            => $sampleRows,
                'is_export'          => false,
                'is_preview'         => true,
                'show_finish_cols'   => false,
                'machNo'             => 'MC-01',
                'namaProduk'         => $namaProduk,
                'noDok'              => $noDok,
                'prosesInfo'         => $procInfo ?: [],
                'dateStart'          => date('Y-m-01'),
                'dateEnd'            => date('Y-m-t'),
                'page_number'        => $totalPreviewPages > 1 ? $pageCounter : 0,
                'page_total'         => $totalPreviewPages > 1 ? $totalPreviewPages : 0,
            ]);
        }

        // Lampirkan Live Preview dari proses pasangan (linked_processes) jika diaktifkan
        if (!empty($mpPrev['enabled']) && !empty($mpPrev['linked_processes'])) {
            foreach ($mpPrev['linked_processes'] as $lp) {
                $lpCode = trim((string)($lp['process_code'] ?? ''));
                if ($lpCode === '' || strcasecmp($lpCode, $processCode) === 0) continue;
                $pageCounter++;
                $domId   = 'table' . $pageCounter;
                $lpType  = (string)($lp['doc_type'] ?? \App\Libraries\StartupHistoryConfig::inferDocTypeFromProcessCode($lpCode));
                $lpLabel = trim((string)($lp['label'] ?? ('Hal ' . $pageCounter)));
                $lpTitle = trim((string)($lp['custom_title'] ?? ''));

                $lpRev = $this->formRevModel->where('process_code', $lpCode)->orderBy('id', 'DESC')->first();
                $lpProcInfo = $this->processModel->where('process_code', $lpCode)->first() ?: [];
                $lpProcName = (string)($lpProcInfo['name'] ?? strtoupper($lpCode));
                $lpNoDok    = trim((string)($lpProcInfo['docno'] ?? $noDok));

                $historyPagesHtml .= '<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 px-3 py-2 mt-4 mb-2 bg-primary text-white rounded shadow-sm small">'
                    . '<div><i class="fas fa-link text-warning me-1"></i> <b>Halaman ' . $pageCounter . ' dari ' . $totalPreviewPages . ' (Proses Pasangan)</b> &mdash; ' . esc($lpLabel)
                    . ' <span class="text-white-50">(' . esc(strtoupper($lpCode)) . ' &bull; ' . esc(strtoupper($lpType)) . ')</span></div>'
                    . '<div>' . $excelModeBadge . '</div>'
                    . '</div>';

                if ($lpRev) {
                    $lpKat    = (string)($lpRev['kategori_form'] ?: $lpType);
                    $lpParams = $this->formParamModel->where('revision_id', $lpRev['id'])->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
                    if (!empty($lpParams)) {
                        $lpTree    = $this->buildTree($lpParams);
                        $lpSamples = $this->buildSampleHistoryRows($lpParams, $lpRev, $lpKat);
                        $lpRevLbl  = str_pad((string)($lpRev['revisi'] ?? '0'), 2, '0', STR_PAD_LEFT);
                        $lpPrefix  = ($lpKat === 'production')
                            ? 'PRODUCTION PROCESS CONTROL SHEET '
                            : (($lpKat === 'foregoing') ? 'FOREGOING CHECK SHEET ' : 'START UP CHECK SHEET ');
                        $lpJudul   = $lpTitle !== ''
                            ? $lpTitle
                            : ((stripos($lpProcName, 'SHEET') !== false) ? $lpProcName : ($lpPrefix . $lpProcName));

                        $historyPagesHtml .= view('history_table_dynamic', [
                            'process_code'       => $lpCode,
                            'judul_proses'       => $lpJudul,
                            'kop_title_override' => $lpTitle,
                            'table_dom_id'       => $domId,
                            'kategori_form'      => $lpKat,
                            'revisi_label'       => $lpRevLbl,
                            'revision'           => $lpRev,
                            'treeParams'         => $lpTree,
                            'alldata'            => $lpSamples,
                            'is_export'          => false,
                            'is_preview'         => true,
                            'show_finish_cols'   => false,
                            'machNo'             => 'MC-01',
                            'namaProduk'         => $namaProduk,
                            'noDok'              => $lpNoDok,
                            'prosesInfo'         => $lpProcInfo,
                            'dateStart'          => date('Y-m-01'),
                            'dateEnd'            => date('Y-m-t'),
                            'page_number'        => $totalPreviewPages > 1 ? $pageCounter : 0,
                            'page_total'         => $totalPreviewPages > 1 ? $totalPreviewPages : 0,
                        ]);
                    } else {
                        $historyPagesHtml .= '<div class="alert alert-warning small">Proses pasangan <b>' . esc($lpCode) . '</b> belum memiliki parameter di Form Builder (saat History/Export asli akan otomatis menarik struktur form-nya).</div>';
                    }
                } else {
                    $historyPagesHtml .= '<div class="alert alert-warning small">Proses pasangan <b>' . esc($lpCode) . '</b> belum dibuka di Form Builder (saat History/Export asli akan otomatis di-load/parse).</div>';
                }
            }
        }

        $historyHtml = $historyPagesHtml;

        return $this->response->setJSON([
            'status'        => 'success',
            'process_code'  => $processCode,
            'process_name'  => $processName,
            'revisi'        => $revision['revisi'] ?? '0',
            'kategori_form' => $kategoriForm,
            'input_html'    => $inputHtml,
            'history_html'  => $historyHtml,
        ]);
    }

    /**
     * Helper pembuat baris contoh realistis untuk Live Preview History.
     */
    private function buildSampleHistoryRows(array $rawParams, array $revision, string $kategoriForm): array
    {
        $gridRowNames  = [];
        $hasSuffixCols = false;
        foreach ($rawParams as $p) {
            if (!empty($p['posisi_grid']) && !in_array($p['posisi_grid'], $gridRowNames, true)) {
                $gridRowNames[] = $p['posisi_grid'];
            }
            if (!empty($p['kolom_db']) && preg_match('/^par\d+[a-z]$/i', (string)$p['kolom_db'])) {
                $hasSuffixCols = true;
            }
        }

        $makeLeafSampleVal = function (array $p, int $idx = 0) use ($kategoriForm): string {
            $tipe  = strtolower((string)($p['tipe_input'] ?? ''));
            $colDb = strtolower((string)($p['kolom_db'] ?? ''));
            $pName = strtolower(trim((string)($p['nama_parameter'] ?? '')));
            $sRule = strtolower(trim((string)($p['shift_rule'] ?? 'all')));

            // Pada sampel ke-2 (Shift B), parameter khusus Shift A otomatis tampil '-'
            if ($idx === 1 && $sRule === 'shift_a') {
                return '-';
            }

            if (strpos($pName, 'note') !== false || strpos($pName, 'catatan') !== false) {
                return '-';
            }
            if ($tipe === 'auto_judgment' || ($kategoriForm === 'startup' && preg_match('/\bjudg(e|ment|ement)\b/', $pName))) {
                return '✔';
            }

            if ($kategoriForm === 'production' && $tipe === 'number') {
                if ($colDb === 'par013') return '2000';
                if ($colDb === 'par014') return $idx === 0 ? '2000' : '1998';
            }

            if (!empty($p['rumus_otomatis'])) {
                $f = is_string($p['rumus_otomatis']) ? json_decode($p['rumus_otomatis'], true) : $p['rumus_otomatis'];
                if (($f['type'] ?? '') === 'ng') return $idx === 0 ? '0' : '2';
                if (($f['type'] ?? '') === 'yield') return $idx === 0 ? '100' : '99.9';
            }

            if ($tipe === 'dropdown_ok_ng') {
                if ($kategoriForm === 'startup') return '✔';
                if ($kategoriForm === 'startup_horizontal') return 'V';
                return 'OK';
            }
            if ($tipe === 'dropdown_custom') {
                if (!empty($p['opsi_dropdown'])) {
                    $opts = is_string($p['opsi_dropdown']) ? json_decode($p['opsi_dropdown'], true) : $p['opsi_dropdown'];
                    if (!is_array($opts)) {
                        $opts = array_values(array_filter(array_map('trim', explode(',', (string)$p['opsi_dropdown']))));
                    }
                    $first = $opts[0] ?? 'OK';
                    return is_array($first) ? (string)($first['value'] ?? $first['label'] ?? 'OK') : (string)$first;
                }
                return 'OK';
            }
            if ($tipe === 'auto_judgment') return '✔';
            if ($tipe === 'time') return $idx === 0 ? '08:15' : '13:30';
            if ($tipe === 'date') {
                $dCfg = \App\Libraries\DatePickerHelper::parseConfig($p['opsi_dropdown'] ?? null);
                return \App\Libraries\DatePickerHelper::sampleValue($dCfg);
            }
            if ($tipe === 'textarea') return 'Kondisi mesin normal (Simulasi Preview)';
            if ($tipe === 'number') {
                $min      = ($p['batas_min'] !== null && $p['batas_min'] !== '') ? (float)$p['batas_min'] : null;
                $max      = ($p['batas_max'] !== null && $p['batas_max'] !== '') ? (float)$p['batas_max'] : null;
                $unitStr  = '';

                // 1. Cek jika batas min/max berada di dalam satuan_opsi (contoh: N 0.6~1.0, MPa 0.01~0.10, sec 0.01~0.15)
                if (!empty($p['satuan_opsi'])) {
                    $u = is_string($p['satuan_opsi']) ? json_decode($p['satuan_opsi'], true) : $p['satuan_opsi'];
                    if (is_array($u) && !empty($u[0])) {
                        $unitStr = trim((string)($u[0]['unit'] ?? ''));
                        if (isset($u[0]['min']) && $u[0]['min'] !== null && $u[0]['min'] !== '') {
                            $min = (float)$u[0]['min'];
                        }
                        if (isset($u[0]['max']) && $u[0]['max'] !== null && $u[0]['max'] !== '') {
                            $max = (float)$u[0]['max'];
                        }
                    }
                }

                // 2. Cek jika menggunakan rentang_ganda (ambil rentang valid pertama)
                if ($min === null && $max === null && !empty($p['rentang_ganda'])) {
                    $rgRaw = $p['rentang_ganda'];
                    if (is_string($rgRaw) && (str_starts_with($rgRaw, '[') || str_starts_with($rgRaw, '{'))) {
                        $parsedRg = json_decode($rgRaw, true);
                        if (is_array($parsedRg) && !empty($parsedRg[0])) {
                            $min = isset($parsedRg[0]['min']) ? (float)$parsedRg[0]['min'] : null;
                            $max = isset($parsedRg[0]['max']) ? (float)$parsedRg[0]['max'] : null;
                        }
                    } elseif (is_string($rgRaw)) {
                        $rgParts = array_map('floatval', explode(',', $rgRaw));
                        if (count($rgParts) >= 2) {
                            $min = $rgParts[0];
                            $max = $rgParts[1];
                        }
                    }
                }

                // 3. Hitung nilai contoh yang dijamin berada di dalam batas standar (mendukung angka negatif seperti -80 kPa!)
                $stepRaw = trim((string)($p['step_value'] ?? 'any'));
                $decimals = 2;
                if ($stepRaw === '1') {
                    $decimals = 0;
                } elseif (is_numeric($stepRaw) && strpos($stepRaw, '.') !== false) {
                    $decimals = min(4, strlen(explode('.', $stepRaw)[1] ?? '2'));
                }

                if ($min !== null && $max !== null) {
                    $span = $max - $min;
                    $ratio = ($idx % 2 === 0) ? 0.45 : 0.60;
                    $val = ($span > 0) ? round($min + ($span * $ratio), max($decimals, ($span < 0.2 ? 3 : 2))) : $min;
                    if ($val < $min) $val = $min;
                    if ($val > $max) $val = $max;
                } elseif ($min !== null) {
                    $delta = ($min == 0.0) ? 1.0 : max(0.5, round(abs($min) * 0.1, 2));
                    $val = round($min + $delta + ($idx * 0.2), $decimals);
                } elseif ($max !== null) {
                    // Jangan pernah di-clamp ke 0! Jika max = -80, maka nilai valid adalah <= -80 (misal -85)
                    $delta = ($max == 0.0) ? 1.0 : max(0.5, round(abs($max) * 0.1, 2));
                    $val = round($max - $delta - ($idx * 0.2), $decimals);
                } else {
                    $val = ($decimals === 0) ? (10 + $idx) : round(9.5 + ($idx * 0.2), $decimals);
                }

                return $unitStr !== '' ? ($val . ' ' . $unitStr) : (string)$val;
            }
            return 'OK';
        };

        $baseMeta = function (int $num, int $blockIdx, int $sampleSet = 0) use ($revision): array {
            return [
                'id'              => $num + $blockIdx,
                'number'          => $num,
                'revisi'          => (string)($revision['revisi'] ?? '0'),
                'process'         => (string)($revision['process_code'] ?? ''),
                'empid'           => $sampleSet === 0 ? '002234' : '002273',
                'empid2'          => '000528',
                'emp_id'          => $sampleSet === 0 ? '002234' : '002273',
                'operator'        => $sampleSet === 0 ? '002234' : '002273',
                'shift'           => $sampleSet === 0 ? 'A' : 'B',
                'group'           => '3S4GW1',
                'shift2'          => 'B',
                'group2'          => '3S4GW2',
                'machno'          => 'MC-01',
                'mc_no'           => 'MC-01',
                'machine'         => 'MC-01',
                'model'           => 'GH06P25A2CC7',
                'model_name'      => 'GH06P25A2CC7',
                'lotno'           => $sampleSet === 0 ? 'L249GA0039A' : 'L249GA0040A',
                'lot_no'          => $sampleSet === 0 ? 'L249GA0039A' : 'L249GA0040A',
                'status'          => 'Approved',
                'work_date'       => date('Y-m-d'),
                'tanggal'         => date('Y-m-d'),
                'created_at'      => date('Y-m-d H:i:s'),
                'std_die_bond'    => '4.9',
                'par000'          => (string)$blockIdx,
                'par001'          => (string)$blockIdx,
                'par008'          => $sampleSet === 0 ? '07:30' : '15:30',
                'par009'          => $sampleSet === 0 ? '11:45' : '19:45',
                'par044'          => 'Approved',
                'par045'          => 'Process Complete',
            ];
        };

        $hasSplitAbc = false;
        foreach ($rawParams as $pCheckAbc) {
            if (strtolower(trim((string)($pCheckAbc['shift_rule'] ?? ''))) === 'split_abc') {
                $hasSplitAbc = true;
                break;
            }
        }

        $presetOptNames = [];
        if (!empty($revision['preset_config'])) {
            $pcDec = is_string($revision['preset_config']) ? json_decode($revision['preset_config'], true) : $revision['preset_config'];
            if (is_array($pcDec) && !empty($pcDec['options'])) {
                foreach ($pcDec['options'] as $po) {
                    if (!empty($po['name'])) $presetOptNames[] = (string)$po['name'];
                }
            }
        }

        $rows = [];
        $histCfgPreview = \App\Libraries\StartupHistoryConfig::resolve($revision, $kategoriForm);
        $histModePreview = $histCfgPreview['template_mode'] ?? 'default';

        if (in_array($histModePreview, ['monthly_1x', 'monthly_shift'], true)) {
            $ymNow = date('Y-m');
            $sampleDays = ($histModePreview === 'monthly_shift') ? [1, 2, 17] : [1, 2, 5];
            $sampleShifts = ($histModePreview === 'monthly_shift') ? ['A', 'B'] : ['A'];
            $seq = 0;
            foreach ($sampleDays as $dDay) {
                foreach ($sampleShifts as $shCode) {
                    $row = $baseMeta(99001 + $seq, $seq + 1, $seq % 2);
                    $dStr = sprintf('%s-%02d', $ymNow, $dDay);
                    $row['work_date']  = $dStr;
                    $row['tanggal']    = $dStr;
                    $row['created_at'] = $dStr . ($shCode === 'A' ? ' 07:30:00' : ' 15:30:00');
                    $row['updated_at'] = $row['created_at'];
                    $row['shift']      = $shCode;
                    $row['supervisor'] = '000528';
                    foreach ($rawParams as $p) {
                        if (empty($p['kolom_db'])) continue;
                        $colDb = strtolower(trim((string)$p['kolom_db']));
                        $row[$colDb] = $makeLeafSampleVal($p, $seq % 2);
                    }
                    $rows[] = $row;
                    $seq++;
                }
            }
        } elseif ($kategoriForm === 'startup' && $hasSplitAbc) {
            $dayConfigs = [
                ['num' => 99001, 'date' => date('Y-m-d', strtotime('-1 day')), 'slots' => [
                    ['block' => 1, 'shift' => 'A', 'emp' => '002234', 'sIdx' => 0],
                    ['block' => 2, 'shift' => 'B', 'emp' => '002273', 'sIdx' => 1],
                    ['block' => 3, 'shift' => 'C', 'emp' => '000528', 'sIdx' => 2],
                ]],
                ['num' => 99002, 'date' => date('Y-m-d'), 'slots' => [
                    ['block' => 1, 'shift' => 'A', 'emp' => '002234', 'sIdx' => 0],
                    ['block' => 2, 'shift' => 'B', 'emp' => '002273', 'sIdx' => 1],
                ]],
            ];
            foreach ($dayConfigs as $dCfg) {
                foreach ($dCfg['slots'] as $sl) {
                    $row = $baseMeta($dCfg['num'], $sl['block'], $sl['sIdx']);
                    $row['work_date']      = $dCfg['date'];
                    $row['tanggal']        = $dCfg['date'];
                    $row['created_at']     = $dCfg['date'] . ' 07:30:00';
                    $row['shift']          = $sl['shift'];
                    $row['empid']          = $sl['emp'];
                    $row['emp_id']         = $sl['emp'];
                    $row['operator']       = $sl['emp'];
                    $row['preset_variant'] = !empty($presetOptNames) ? $presetOptNames[$sl['sIdx'] % count($presetOptNames)] : '';
                    foreach ($rawParams as $p) {
                        if (empty($p['kolom_db'])) continue;
                        $colDb = strtolower(trim((string)$p['kolom_db']));
                        $isAbc = (strtolower(trim((string)($p['shift_rule'] ?? ''))) === 'split_abc');
                        if ($sl['block'] === 1 || $isAbc) {
                            $row[$colDb] = $makeLeafSampleVal($p, $sl['sIdx'] % 2);
                        } else {
                            $row[$colDb] = null;
                        }
                    }
                    $rows[] = $row;
                }
            }
        } elseif (!empty($gridRowNames) && $hasSuffixCols) {
            foreach ($gridRowNames as $rIdx => $rLabel) {
                $row = $baseMeta(99001, $rIdx + 1, 0);
                foreach ($rawParams as $p) {
                    if (empty($p['kolom_db'])) continue;
                    $colDb   = strtolower(trim((string)$p['kolom_db']));
                    $baseCol = preg_replace('/[a-z]$/i', '', $colDb);
                    if (!empty($p['posisi_grid'])) {
                        if ($p['posisi_grid'] === $rLabel) {
                            $val = $makeLeafSampleVal($p, $rIdx);
                            $row[$baseCol] = $val;
                            $row[$colDb]   = $val;
                        }
                    } else {
                        $row[$colDb] = $makeLeafSampleVal($p, 0);
                    }
                }
                $rows[] = $row;
            }
        } else {
            for ($s = 0; $s < 2; $s++) {
                $row = $baseMeta(99001 + $s, 1, $s);
                foreach ($rawParams as $p) {
                    if (empty($p['kolom_db'])) continue;
                    $colDb = strtolower(trim((string)$p['kolom_db']));
                    $row[$colDb] = $makeLeafSampleVal($p, $s);
                }
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * Clone / Salin Struktur Parameter, Catatan SOP, & Mode Layout dari Proses Lain.
     */
    public function cloneFromProcess()
    {
        $targetRevisionId = (int)$this->request->getPost('target_revision_id');
        $sourceProcess    = trim((string)$this->request->getPost('source_process'));
        $sourceRevisionId = (int)$this->request->getPost('source_revision_id');

        if (!$targetRevisionId || ($sourceProcess === '' && !$sourceRevisionId)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Pilih proses sumber terlebih dahulu!']);
        }

        $targetRev = $this->formRevModel->find($targetRevisionId);
        if (!$targetRev) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Revisi tujuan tidak ditemukan!']);
        }

        if ($sourceRevisionId > 0) {
            $sourceRev = $this->formRevModel->find($sourceRevisionId);
        } else {
            $sourceRev = $this->formRevModel->where('process_code', $sourceProcess)->orderBy('id', 'DESC')->first();
            if (!$sourceRev && $sourceProcess !== '') {
                $srcProcRow = $this->processModel->where('process_code', $sourceProcess)->first();
                $parts      = explode('-', strtolower($sourceProcess));
                $srcKat     = (($parts[1] ?? 'p') === 's') ? 'startup' : ((($parts[1] ?? 'p') === 'f') ? 'foregoing' : 'production');
                $this->formRevModel->protect(false)->insert([
                    'process_code'  => $sourceProcess,
                    'revisi'        => $srcProcRow['revisi'] ?? '0',
                    'kategori_form' => $srcKat,
                    'created_at'    => date('Y-m-d H:i:s'),
                ]);
                $newSrcRevId = (int)$this->formRevModel->getInsertID();
                $this->parseSingleProcess($sourceProcess, $newSrcRevId, $srcKat);
                $sourceRev = $this->formRevModel->find($newSrcRevId);
            }
        }

        if (!$sourceRev) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Revisi proses sumber tidak ditemukan!']);
        }

        if ((int)$sourceRev['id'] === (int)$targetRev['id']) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Tidak dapat menyalin dari revisi yang sama persis!']);
        }

        $sourceParams = $this->formParamModel->where('revision_id', $sourceRev['id'])->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
        if (empty($sourceParams)) {
            $this->parseSingleProcess($sourceRev['process_code'], $sourceRev['id'], $sourceRev['kategori_form'] ?? 'production');
            $sourceParams = $this->formParamModel->where('revision_id', $sourceRev['id'])->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
        }

        if (empty($sourceParams)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Proses sumber belum memiliki parameter apa pun untuk disalin!']);
        }

        $targetKat   = (string)($targetRev['kategori_form'] ?? 'production');
        $targetRules = $this->getParSlotRules($targetKat);

        // Hapus parameter lama pada revisi tujuan, lalu salin metadata & pohon parameter dari sumber
        $this->formParamModel->where('revision_id', $targetRevisionId)->delete();
        $this->formRevModel->protect(false)->update($targetRevisionId, [
            'layout_mode'       => $sourceRev['layout_mode'] ?? 'standard',
            'catatan_sop'       => $sourceRev['catatan_sop'] ?? null,
            'preset_config'     => $sourceRev['preset_config'] ?? null,
            'model_std_targets' => $sourceRev['model_std_targets'] ?? null,
            'history_config'    => $sourceRev['history_config'] ?? null,
        ]);

        $this->allocatedParNums = [];
        $remappedBaseMap = []; // remap otomatis jika kolom sumber menabrak kolom sistem kategori tujuan

        $tree = $this->buildTree($sourceParams);
        $clonedCount = 0;

        try {
            $cloneRecursive = function (array $nodes, $newParentId = null) use (
                &$cloneRecursive,
                &$clonedCount,
                &$remappedBaseMap,
                $targetRevisionId,
                $targetRules
            ) {
                foreach ($nodes as $node) {
                    $children = $node['children'] ?? [];
                    unset($node['id'], $node['children']);
                    $node['revision_id'] = $targetRevisionId;
                    $node['parent_id']   = $newParentId;

                    if (!empty($node['kolom_db']) && preg_match('/^par(\d+)([a-z]?)$/i', (string)$node['kolom_db'], $m)) {
                        $num = (int)$m[1];
                        $suf = strtolower($m[2] ?? '');
                        if ($num < 1 || $num > $targetRules['max_num'] || in_array($num, $targetRules['reserved_nums'], true)) {
                            if (!isset($remappedBaseMap[$num])) {
                                $remappedBaseMap[$num] = $this->generateNextParCode($targetRevisionId);
                            }
                            $node['kolom_db'] = $remappedBaseMap[$num] . $suf;
                        } else {
                            if (!in_array($num, $this->allocatedParNums, true)) {
                                $this->allocatedParNums[] = $num;
                            }
                            $node['kolom_db'] = 'par' . str_pad((string)$num, 3, '0', STR_PAD_LEFT) . $suf;
                        }
                    }

                    $this->formParamModel->protect(false)->insert($node);
                    $insertedId = (int)$this->formParamModel->getInsertID();
                    $clonedCount++;

                    if (!empty($children)) {
                        $cloneRecursive($children, $insertedId);
                    }
                }
            };

            $cloneRecursive($tree, null);
        } catch (\RuntimeException $e) {
            return $this->response->setJSON(['status' => 'error', 'message' => $e->getMessage()]);
        }

        $this->catatLog(
            'CLONE STRUKTUR FORM',
            "Menyalin {$clonedCount} parameter & Catatan SOP dari proses " . strtoupper($sourceRev['process_code']) . " (Revisi {$sourceRev['revisi']}) ke Revisi {$targetRev['revisi']}",
            $targetRev['process_code'] ?? ''
        );

        return $this->response->setJSON([
            'status'  => 'success',
            'count'   => $clonedCount,
            'message' => "Berhasil menyalin {$clonedCount} item parameter dari proses " . strtoupper($sourceRev['process_code']) . " (Revisi {$sourceRev['revisi']})!"
        ]);
    }

    /**
     * Pulihkan / Salin struktur dari Revisi Arsip Lama ke Revisi Aktif Terbaru (tanpa merusak kunci riwayat).
     */
    public function restoreRevision()
    {
        $sourceRevisionId = (int)$this->request->getPost('source_revision_id');
        if (!$sourceRevisionId) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'ID revisi sumber tidak valid!']);
        }

        $sourceRev = $this->formRevModel->find($sourceRevisionId);
        if (!$sourceRev) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Data revisi arsip tidak ditemukan!']);
        }

        $procCode  = (string)$sourceRev['process_code'];
        $latestRev = $this->formRevModel->where('process_code', $procCode)->orderBy('id', 'DESC')->first();

        if (!$latestRev || (int)$latestRev['id'] === (int)$sourceRev['id']) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Revisi ini sudah menjadi revisi aktif terbaru!']);
        }

        $latestRevId  = (int)$latestRev['id'];
        $sourceParams = $this->formParamModel->where('revision_id', $sourceRevisionId)->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
        $tree         = $this->buildTree($sourceParams);

        $this->formParamModel->where('revision_id', $latestRevId)->delete();
        $this->formRevModel->protect(false)->update($latestRevId, [
            'kategori_form'     => $sourceRev['kategori_form'] ?? $latestRev['kategori_form'],
            'layout_mode'       => $sourceRev['layout_mode'] ?? 'standard',
            'catatan_sop'       => $sourceRev['catatan_sop'] ?? null,
            'preset_config'     => $sourceRev['preset_config'] ?? null,
            'model_std_targets' => $sourceRev['model_std_targets'] ?? null,
            'history_config'    => $sourceRev['history_config'] ?? null,
        ]);

        $restoredCount = 0;
        $dupRecursive = function (array $nodes, $newParentId = null) use (&$dupRecursive, &$restoredCount, $latestRevId) {
            foreach ($nodes as $node) {
                $children = $node['children'] ?? [];
                unset($node['id'], $node['children']);
                $node['revision_id'] = $latestRevId;
                $node['parent_id']   = $newParentId;

                $this->formParamModel->protect(false)->insert($node);
                $insertedId = (int)$this->formParamModel->getInsertID();
                $restoredCount++;

                if (!empty($children)) {
                    $dupRecursive($children, $insertedId);
                }
            }
        };
        $dupRecursive($tree, null);

        $this->catatLog(
            'PULIHKAN REVISI',
            "Menyalin/memulihkan struktur dari Revisi {$sourceRev['revisi']} ({$restoredCount} item) ke Revisi Aktif (Revisi {$latestRev['revisi']})",
            $procCode
        );

        return $this->response->setJSON([
            'status'             => 'success',
            'latest_revision_id' => $latestRevId,
            'message'            => "Struktur dari Revisi {$sourceRev['revisi']} berhasil disalin ke Revisi Aktif (Revisi {$latestRev['revisi']})!"
        ]);
    }

    // 8. Endpoint Render Tabel Dinamis untuk Halaman Input & Edit Operator
    public function renderOperatorForm()
    {
        $processCode  = trim((string)($this->request->getPost('process') ?: $this->request->getGet('process')));
        $selectedType = trim((string)($this->request->getPost('doc_type') ?: $this->request->getGet('doc_type')));

        if (!$processCode) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Process code kosong']);
        }

        $res = $this->buildOperatorFormPayload($processCode, $selectedType, null, null, null);
        if (($res['status'] ?? '') === 'error' && (int)($res['http'] ?? 200) === 404) {
            return $this->response->setStatusCode(404)->setJSON($res);
        }
        return $this->response->setJSON($res);
    }

    /**
     * Helper publik untuk merender HTML Form Builder pada halaman Edit (Production, Startup, Foregoing)
     * sesuai dengan versi Revisi saat dokumen tersebut dibuat!
     */
    public function buildOperatorFormPayload(string $processCode, string $selectedType = '', ?array $alldata = null, $number = null, ?string $targetRevisi = null): array
    {
        if (!empty($selectedType) && in_array($selectedType, ['startup', 'startup_horizontal', 'production', 'foregoing'])) {
            $detectedKategori = $selectedType;
        } else {
            $parts    = explode('-', strtolower($processCode));
            $typeKode = $parts[1] ?? 'p';
            $detectedKategori = ($typeKode === 's') ? 'startup' : (($typeKode === 'f') ? 'foregoing' : 'production');
        }

        // Jika sedang mengedit dokumen lama yang memiliki nomor revisi spesifik, cari revisi yang sesuai
        $revision = null;
        if ($targetRevisi !== null && $targetRevisi !== '' && $targetRevisi !== '-') {
            $revs = $this->formRevModel->where('process_code', $processCode)->orderBy('id', 'DESC')->findAll();
            foreach ($revs as $rItem) {
                if (
                    strcasecmp((string)$rItem['revisi'], $targetRevisi) === 0 ||
                    (is_numeric($rItem['revisi']) && is_numeric($targetRevisi) && (int)$rItem['revisi'] === (int)$targetRevisi)
                ) {
                    $revision = $rItem;
                    break;
                }
            }
        }

        if (!$revision) {
            $revision = $this->formRevModel->where('process_code', $processCode)->orderBy('id', 'DESC')->first();
        }

        if (!$revision) {
            $procRow = $this->processModel->where('process_code', $processCode)->first();
            if (!$procRow) {
                return [
                    'status'  => 'error',
                    'http'    => 404,
                    'message' => "Proses '{$processCode}' tidak terdaftar pada tabel master proses."
                ];
            }
            $revCode = $procRow['revisi'] ?? '0';
            $this->formRevModel->protect(false)->insert([
                'process_code'  => $processCode,
                'revisi'        => $revCode,
                'kategori_form' => $detectedKategori,
                'created_at'    => date('Y-m-d H:i:s')
            ]);
            $revisionId = $this->formRevModel->getInsertID();
            $revision   = $this->formRevModel->find($revisionId);
        } else {
            $revisionId = $revision['id'];
        }

        $rawParams = $this->formParamModel->where('revision_id', $revisionId)->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
        if (empty($rawParams)) {
            $this->parseSingleProcess($processCode, $revisionId, $detectedKategori);
            $revision  = $this->formRevModel->find($revisionId);
            $rawParams = $this->formParamModel->where('revision_id', $revisionId)->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
        }

        $treeParams    = $this->buildTree($rawParams);
        $maxTableDepth = 0;
        foreach ($treeParams as $node) {
            $d = $this->calculateDepth($node);
            if ($d > $maxTableDepth) $maxTableDepth = $d;
        }

        $procInfo = $this->processModel->where('process_code', $processCode)->first();

        // Jika membuka dokumen edit (Production / Foregoing) yang sudah memiliki Model Name,
        // muat Standar Model-nya secara read-only agar langsung aktif saat halaman edit terbuka.
        $initialModelName      = '';
        $initialModelStandards = null;
        $rawEditModel = (is_array($alldata) && !empty($alldata[0]['model'])) ? strtoupper(trim((string)$alldata[0]['model'])) : '';
        if ($rawEditModel !== '' && $rawEditModel !== '-') {
            $initialModelName = $rawEditModel;
            try {
                $modelListModel = new \App\Models\ModelListModel();
                $procLow = strtolower(trim($processCode));
                $mRow = $modelListModel->groupStart()
                    ->where('process_code', $procLow)
                    ->orWhere('process_code', strtoupper($procLow))
                    ->orWhere('LOWER(TRIM(process_code))', $procLow)
                    ->groupEnd()
                    ->where('model_name', $rawEditModel)
                    ->first();
                if ($mRow && !empty($mRow['standards_json'])) {
                    $decStd = json_decode((string)$mRow['standards_json'], true);
                    if (is_array($decStd) && !empty($decStd)) {
                        $initialModelStandards = $decStd;
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', 'Gagal memuat initial model standards: ' . $e->getMessage());
            }
        }

        $viewData = [
            'process_code'            => $processCode,
            'process_name'            => $procInfo['name'] ?? $processCode,
            'revision'                => $revision,
            'kategori_form'           => $revision['kategori_form'] ?? $detectedKategori,
            'treeParams'              => $treeParams,
            'maxTableDepth'           => max(1, $maxTableDepth),
            'alldata'                 => $alldata,
            'number'                  => $number,
            'initial_model_name'      => $initialModelName,
            'initial_model_standards' => $initialModelStandards,
        ];

        $html = view('form_input_dynamic', $viewData);

        return [
            'status'      => 'success',
            'revisi'      => $revision['revisi'],
            'revision_id' => $revision['id'],
            'html'        => $html
        ];
    }

    /**
     * Helper publik untuk merender Tabel Detail (History per Number) di Modal Operations (Production, Startup, Foregoing)
     */
    public function renderDetailTableByRows(string $processCode, string $typeProcess, array $alldata, bool $showFinishCols = false): string
    {
        $rowRevisi = isset($alldata[0]['revisi']) ? trim((string)$alldata[0]['revisi']) : '';
        $revs      = $this->formRevModel->where('process_code', $processCode)->orderBy('id', 'DESC')->findAll();

        if (empty($revs)) {
            $procRow = $this->processModel->where('process_code', $processCode)->first();
            $this->formRevModel->protect(false)->insert([
                'process_code'  => $processCode,
                'revisi'        => (string)($procRow['revisi'] ?? '0'),
                'kategori_form' => $typeProcess,
                'created_at'    => date('Y-m-d H:i:s')
            ]);
            $revs = $this->formRevModel->where('process_code', $processCode)->orderBy('id', 'DESC')->findAll();
        }

        $activeRevRow = $revs[0];
        if ($rowRevisi !== '' && $rowRevisi !== '-') {
            foreach ($revs as $rItem) {
                if (
                    strcasecmp((string)$rItem['revisi'], $rowRevisi) === 0 ||
                    (is_numeric($rItem['revisi']) && is_numeric($rowRevisi) && (int)$rItem['revisi'] === (int)$rowRevisi)
                ) {
                    $activeRevRow = $rItem;
                    break;
                }
            }
        }

        $rawParams = $this->formParamModel->where('revision_id', $activeRevRow['id'])->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
        if (empty($rawParams)) {
            $this->parseSingleProcess($processCode, $activeRevRow['id'], $typeProcess);
            $activeRevRow = $this->formRevModel->find($activeRevRow['id']);
            $rawParams    = $this->formParamModel->where('revision_id', $activeRevRow['id'])->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();
        }

        $treeParams = $this->buildTree($rawParams);
        $procInfo   = $this->processModel->where('process_code', $processCode)->first();
        $revLabel   = str_pad((string)($activeRevRow['revisi'] ?? '0'), 2, '0', STR_PAD_LEFT);

        return view('history_table_dynamic', [
            'process_code'     => $processCode,
            'judul_proses'     => $procInfo['name'] ?? $processCode,
            'kategori_form'    => $activeRevRow['kategori_form'] ?? $typeProcess,
            'revisi_label'     => $revLabel,
            'revision'         => $activeRevRow,
            'treeParams'       => $treeParams,
            'alldata'          => $alldata,
            'is_export'        => false,
            'show_finish_cols' => $showFinishCols
        ]);
    }

    // --- MESIN PEMBEDAH HTML V7 (DELEGASI KE LEGACYFORMPARSER: RENDER PHP ASLI + DETEKSI SUB-MATRIKS & ATRIBUT LENGKAP) ---
    private function parseSingleProcess($processCode, $revisionId, $kategori)
    {
        $parser = new \App\Libraries\LegacyFormParser();
        return $parser->syncProcessToRevision(
            (string)$processCode,
            (int)$revisionId,
            (string)$kategori,
            $this->formRevModel,
            $this->formParamModel
        );
    }

    private function buildTree(array $elements, $parentId = null)
    {
        $branch = [];
        foreach ($elements as $element) {
            if ($element['parent_id'] == $parentId) {
                $children = $this->buildTree($elements, $element['id']);
                $element['children'] = $children ?: [];
                $branch[] = $element;
            }
        }
        return $branch;
    }

    private function calculateDepth($node)
    {
        if (\App\Libraries\SubMatrixHelper::isSubMatrixNode($node)) {
            return 2;
        }
        if (empty($node['children'])) {
            return 1;
        }
        $maxDepth = 0;
        foreach ($node['children'] as $child) {
            $depth = $this->calculateDepth($child);
            if ($depth > $maxDepth) {
                $maxDepth = $depth;
            }
        }
        return $maxDepth + 1;
    }

   // --- HELPER PENCATAT LOG ACTIVITY OTOMATIS (SESUAI LOGACTIVITYMODEL) ---
    private function catatLog(string $aksi, string $detail, string $processCode = '')
    {
        try {
            $tableName = $processCode !== '' ? strtoupper($processCode) : 'form_parameters';
            $pesan     = "[Form Builder - {$aksi}] {$detail}";

            // Gunakan fungsi logAction bawaan LogActivityModel
            if (method_exists($this->logActivityModel, 'logAction')) {
                $res = $this->logActivityModel->logAction($aksi, $pesan, $tableName);
                if ($res !== false) {
                    return;
                }
            }

            // Fallback insert langsung jika session positionid kosong/berbeda
            $session = session();
            $this->logActivityModel->protect(false)->insert([
                'emp_id'        => (string)($session->get('empid') ?? 'admin'),
                'type_activity' => $aksi,
                'activity'      => $pesan,
                'user'          => (string)($session->get('name') ?? $session->get('empid') ?? 'admin'),
                'table_name'    => $tableName,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mencatat Log Activity FormBuilder: ' . $e->getMessage());
        }
    }

    /**
     * Memeriksa apakah suatu proses startup berformat Horizontal (Mendatar) atau Vertikal (Menurun).
     */
    private function isStartupProcessHorizontal(string $processCode, string $deviceCode = ''): bool
    {
        $processCode = strtolower(trim($processCode));
        if ($processCode === '') {
            return false;
        }

        // 1. Cek dari database form_revisions jika sudah pernah tersimpan
        $revRow = $this->formRevModel->where('process_code', $processCode)
                                     ->orderBy('id', 'DESC')
                                     ->first();
        if ($revRow && !empty($revRow['kategori_form'])) {
            if ($revRow['kategori_form'] === 'startup_horizontal') {
                return true;
            }
            if ($revRow['kategori_form'] === 'startup') {
                return false;
            }
        }

        // 2. Karakteristik kode proses: Burn In (-bi*) dan Ag Paste Hardening (-ag) adalah proses Mendatar (Horizontal)
        if (preg_match('/-s-bi[0-9]*$/', $processCode) || preg_match('/-s-ag$/', $processCode)) {
            return true;
        }

        // 3. Cek file template view jika ada
        if ($deviceCode === '') {
            $parts = explode('-', $processCode);
            $deviceCode = $parts[0] ?? '';
        }

        if ($deviceCode !== '') {
            $viewFile = APPPATH . 'Views/layout/' . $deviceCode . '/input/startup/' . $processCode . '.php';
            if (is_file($viewFile)) {
                $fileContent = @file_get_contents($viewFile);
                if ($fileContent !== false) {
                    if (preg_match('/<tbody>\s*<td/i', $fileContent)) {
                        return true;
                    }
                    if (preg_match('/<tr[^>]*>(.*?)<\/tr>/is', $fileContent, $mTr)) {
                        $inputCount = preg_match_all('/<(?:input|select)\b/i', $mTr[1], $dummy);
                        if ($inputCount > 1) {
                            return true;
                        }
                    }
                }
            }
        }

        return false;
    }

    /**
     * Halaman Dokumentasi Resmi Sistem (Arsitektur 360°, Panduan Peran, Alur Proses, & Referensi Teknis).
     * Terbuka untuk seluruh pengguna aplikasi (Operator, Leader/Foreman, Admin/QC, Manajemen, & Tim IT).
     */
    public function blueprintStudio()
    {
        $docFile = is_file(ROOTPATH . 'DOCS/CMS_System_Documentation.html')
            ? ROOTPATH . 'DOCS/CMS_System_Documentation.html'
            : ROOTPATH . 'docs/CMS_System_Documentation.html';
        if (!is_file($docFile)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->response
            ->setHeader('Content-Type', 'text/html; charset=UTF-8')
            ->setHeader('Cache-Control', 'no-cache, must-revalidate')
            ->setBody((string) file_get_contents($docFile));
    }
}