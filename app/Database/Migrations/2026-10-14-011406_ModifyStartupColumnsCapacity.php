<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ModifyStartupColumnsCapacity extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        if (! $this->db->tableExists('startup')) {
            return;
        }

        // 1. Memperbesar kapasitas kolom dari VARCHAR(11) menjadi VARCHAR(30)
        // Tujuan: Agar cukup menampung angka beserta teks satuannya (Contoh: "0.005 kgf/cm^2")
        $targetCols = ['par015', 'par016', 'par018', 'par019', 'par020', 'par021'];
        $fieldMeta  = [];
        foreach ($this->db->getFieldData('startup') as $meta) {
            $fieldMeta[strtolower($meta->name)] = $meta;
        }

        $fields = [];
        foreach ($targetCols as $col) {
            if (! isset($fieldMeta[$col])) {
                continue;
            }
            $type      = strtolower((string) ($fieldMeta[$col]->type ?? ''));
            $maxLength = (int) ($fieldMeta[$col]->max_length ?? 0);

            // Lewati jika sudah bertipe TEXT atau VARCHAR >= 30 agar tidak memotong data eksisting
            if (in_array($type, ['text', 'mediumtext', 'longtext'], true)) {
                continue;
            }
            if ($type === 'varchar' && $maxLength >= 30) {
                continue;
            }

            $fields[$col] = ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true];
        }

        if (! empty($fields)) {
            $this->forge->modifyColumn('startup', $fields);
            $this->db->resetDataCache();
        }

        // ==============================================================================
        // 2. CLEAN UP (OPSIONAL)
        // Jika sebelumnya abang sempat terlanjur mengeksekusi query Skenario A 
        // (menambah kolom par015_unit dst) langsung di phpMyAdmin, 
        // hapus tanda komentar (//) pada baris di bawah ini agar kolom tersebut dihapus otomatis.
        // ==============================================================================
        // $this->forge->dropColumn('startup', ['par015_unit', 'par016_unit', 'par018_unit', 'par019_unit', 'par020_unit', 'par021_unit']);
    }

    public function down()
    {
        $this->db->resetDataCache();

        if (! $this->db->tableExists('startup')) {
            return;
        }

        // Kembalikan ke pengaturan awal jika sewaktu-waktu di-rollback (VARCHAR 11)
        $existingCols = array_map('strtolower', $this->db->getFieldNames('startup') ?: []);
        $fields       = [];
        foreach (['par015', 'par016', 'par018', 'par019', 'par020', 'par021'] as $col) {
            if (in_array($col, $existingCols, true)) {
                $fields[$col] = ['type' => 'VARCHAR', 'constraint' => 11, 'null' => true];
            }
        }

        if (! empty($fields)) {
            $this->forge->modifyColumn('startup', $fields);
            $this->db->resetDataCache();
        }
    }
}