<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRejectColumnsToForegoing extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        $fields = [
            'reject_reason' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'reject_by' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'reject_date' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ];

        // Cek dulu per kolom apakah sudah ada di tabel 'foregoing'
        if ($this->db->tableExists('foregoing')) {
            $existingCols = array_map('strtolower', $this->db->getFieldNames('foregoing') ?: []);
            $toAdd        = [];

            foreach ($fields as $colName => $colDef) {
                if (! in_array(strtolower($colName), $existingCols, true)) {
                    $toAdd[$colName] = $colDef;
                }
            }

            if (! empty($toAdd)) {
                $this->forge->addColumn('foregoing', $toAdd);
                $this->db->resetDataCache();
            }
        }
    }

    public function down()
    {
        $this->db->resetDataCache();

        // Cek dulu per kolom apakah ada sebelum dihapus saat rollback
        if ($this->db->tableExists('foregoing')) {
            $existingCols = array_map('strtolower', $this->db->getFieldNames('foregoing') ?: []);
            foreach (['reject_reason', 'reject_by', 'reject_date'] as $col) {
                if (in_array(strtolower($col), $existingCols, true)) {
                    $this->forge->dropColumn('foregoing', $col);
                }
            }

            $this->db->resetDataCache();
        }
    }
}