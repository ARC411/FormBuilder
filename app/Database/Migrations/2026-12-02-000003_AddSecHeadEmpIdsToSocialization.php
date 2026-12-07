<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSecHeadEmpIdsToSocialization extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        $fields = [
            'exec_sec_head_empid' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'after'      => 'socialization_date',
            ],
            'orig_sec_head_empid' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'after'      => 'impl_submitted_at',
            ],
        ];

        if ($this->db->tableExists('socialization_forms')) {
            $existingCols = array_map('strtolower', $this->db->getFieldNames('socialization_forms') ?: []);

            foreach ($fields as $colName => $colDef) {
                if (in_array(strtolower($colName), $existingCols, true)) {
                    continue;
                }
                if (isset($colDef['after']) && ! in_array(strtolower($colDef['after']), $existingCols, true)) {
                    unset($colDef['after']);
                }
                $this->forge->addColumn('socialization_forms', [$colName => $colDef]);
                $existingCols[] = strtolower($colName);
            }

            $this->db->resetDataCache();
        }
    }

    public function down()
    {
        $this->db->resetDataCache();

        if ($this->db->tableExists('socialization_forms')) {
            $existingCols = array_map('strtolower', $this->db->getFieldNames('socialization_forms') ?: []);
            foreach (['exec_sec_head_empid', 'orig_sec_head_empid'] as $col) {
                if (in_array(strtolower($col), $existingCols, true)) {
                    $this->forge->dropColumn('socialization_forms', $col);
                }
            }

            $this->db->resetDataCache();
        }
    }
}
