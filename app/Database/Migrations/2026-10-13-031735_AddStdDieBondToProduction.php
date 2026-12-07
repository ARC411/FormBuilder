<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddStdDieBondToProduction extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        if ($this->db->tableExists('production')) {
            $existingCols = array_map('strtolower', $this->db->getFieldNames('production') ?: []);

            if (! in_array('std_die_bond', $existingCols, true)) {
                $field = [
                    'type'       => 'VARCHAR',
                    'constraint' => '10',
                    'null'       => true,
                ];
                if (in_array('lotno', $existingCols, true)) {
                    $field['after'] = 'lotno'; // Akan diletakkan setelah kolom lotno
                }

                $this->forge->addColumn('production', ['std_die_bond' => $field]);
                $this->db->resetDataCache();
            }
        }
    }

    public function down()
    {
        $this->db->resetDataCache();

        if ($this->db->tableExists('production')) {
            $existingCols = array_map('strtolower', $this->db->getFieldNames('production') ?: []);
            if (in_array('std_die_bond', $existingCols, true)) {
                $this->forge->dropColumn('production', 'std_die_bond');
                $this->db->resetDataCache();
            }
        }
    }
}
