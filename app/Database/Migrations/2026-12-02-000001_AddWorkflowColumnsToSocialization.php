<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddWorkflowColumnsToSocialization extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        $fields = [
            'exec_sec_head_email' => [
                'type'       => 'VARCHAR',
                'constraint' => 191,
                'null'       => true,
                'after'      => 'socialization_date',
            ],
            'exec_notified_at' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'exec_sec_head_email',
            ],
            'exec_confirmed_date' => [
                'type'  => 'DATE',
                'null'  => true,
                'after' => 'exec_notified_at',
            ],
            'exec_confirmed_by_empid' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'after'      => 'exec_confirmed_date',
            ],
            'exec_confirmed_by_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'after'      => 'exec_confirmed_by_empid',
            ],
            'exec_confirmed_at' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'exec_confirmed_by_name',
            ],
            'impl_submitted_at' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'implementation_record',
            ],
            'orig_sec_head_email' => [
                'type'       => 'VARCHAR',
                'constraint' => 191,
                'null'       => true,
                'after'      => 'impl_submitted_at',
            ],
            'orig_notified_at' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'orig_sec_head_email',
            ],
            'qa_email' => [
                'type'       => 'VARCHAR',
                'constraint' => 191,
                'null'       => true,
                'after'      => 'confirmed_at',
            ],
            'qa_notified_at' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'qa_email',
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
            $colsToDrop   = [
                'exec_sec_head_email',
                'exec_notified_at',
                'exec_confirmed_date',
                'exec_confirmed_by_empid',
                'exec_confirmed_by_name',
                'exec_confirmed_at',
                'impl_submitted_at',
                'orig_sec_head_email',
                'orig_notified_at',
                'qa_email',
                'qa_notified_at',
            ];

            foreach ($colsToDrop as $col) {
                if (in_array(strtolower($col), $existingCols, true)) {
                    $this->forge->dropColumn('socialization_forms', $col);
                }
            }

            $this->db->resetDataCache();
        }
    }
}
