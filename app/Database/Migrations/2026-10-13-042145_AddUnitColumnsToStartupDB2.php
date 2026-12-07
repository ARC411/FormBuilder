<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUnitColumnsToStartupDB2 extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        $fields = [
            'par015_unit' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'par016_unit' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'par018_unit' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'par019_unit' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'par020_unit' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'par021_unit' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
        ];

        // Menambahkan kolom yang belum ada ke tabel startup
        if ($this->db->tableExists('startup')) {
            $existingCols = array_map('strtolower', $this->db->getFieldNames('startup') ?: []);
            $toAdd        = [];

            foreach ($fields as $colName => $colDef) {
                if (! in_array(strtolower($colName), $existingCols, true)) {
                    $toAdd[$colName] = $colDef;
                }
            }

            if (! empty($toAdd)) {
                $this->forge->addColumn('startup', $toAdd);
                $this->db->resetDataCache();
            }
        }
    }

    public function down()
    {
        $this->db->resetDataCache();

        if ($this->db->tableExists('startup')) {
            $existingCols = array_map('strtolower', $this->db->getFieldNames('startup') ?: []);
            $colsToDrop   = ['par015_unit', 'par016_unit', 'par018_unit', 'par019_unit', 'par020_unit', 'par021_unit'];

            foreach ($colsToDrop as $col) {
                if (in_array(strtolower($col), $existingCols, true)) {
                    $this->forge->dropColumn('startup', $col);
                }
            }

            $this->db->resetDataCache();
        }
    }
}