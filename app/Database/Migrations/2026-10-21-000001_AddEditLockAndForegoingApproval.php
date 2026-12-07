<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddEditLockAndForegoingApproval extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        // 1. Tambah kolom pada tabel foregoing
        $foregoingFields = [
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'default'    => null,
                'after'      => 'shift',
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'default'    => 'Pending',
                'after'      => 'revisi',
            ],
            'role' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'default'    => null,
                'after'      => 'status',
            ],
            'foreman' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'default'    => null,
                'after'      => 'role',
            ],
            'leader' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'default'    => null,
                'after'      => 'foreman',
            ],
            'supervisor' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'default'    => null,
                'after'      => 'leader',
            ],
            'edit_status' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'null'       => false,
                'default'    => 0,
                'comment'    => '0=Locked, 1=Requested, 2=Unlocked',
                'after'      => 'supervisor',
            ],
            'unlocked_by' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'default'    => null,
                'after'      => 'edit_status',
            ],
        ];

        if ($this->db->tableExists('foregoing')) {
            $existingCols = array_map('strtolower', $this->db->getFieldNames('foregoing') ?: []);
            foreach ($foregoingFields as $colName => $colDef) {
                if (in_array(strtolower($colName), $existingCols, true)) {
                    continue;
                }
                if (isset($colDef['after']) && ! in_array(strtolower($colDef['after']), $existingCols, true)) {
                    unset($colDef['after']);
                }
                $this->forge->addColumn('foregoing', [$colName => $colDef]);
                $existingCols[] = strtolower($colName);
            }
        }

        // 2. Tambah kolom edit_status & unlocked_by pada tabel startup
        $startupFields = [
            'edit_status' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'null'       => false,
                'default'    => 0,
                'comment'    => '0=Locked, 1=Requested, 2=Unlocked',
                'after'      => 'revisi',
            ],
            'unlocked_by' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'default'    => null,
                'after'      => 'edit_status',
            ],
        ];

        if ($this->db->tableExists('startup')) {
            $existingCols = array_map('strtolower', $this->db->getFieldNames('startup') ?: []);
            foreach ($startupFields as $colName => $colDef) {
                if (in_array(strtolower($colName), $existingCols, true)) {
                    continue;
                }
                if (isset($colDef['after']) && ! in_array(strtolower($colDef['after']), $existingCols, true)) {
                    unset($colDef['after']);
                }
                $this->forge->addColumn('startup', [$colName => $colDef]);
                $existingCols[] = strtolower($colName);
            }
        }

        $this->db->resetDataCache();
    }

    public function down()
    {
        $this->db->resetDataCache();

        if ($this->db->tableExists('foregoing')) {
            $existingCols  = array_map('strtolower', $this->db->getFieldNames('foregoing') ?: []);
            $foregoingCols = ['name', 'status', 'role', 'foreman', 'leader', 'supervisor', 'edit_status', 'unlocked_by'];
            foreach ($foregoingCols as $col) {
                if (in_array(strtolower($col), $existingCols, true)) {
                    $this->forge->dropColumn('foregoing', $col);
                }
            }
        }

        if ($this->db->tableExists('startup')) {
            $existingCols = array_map('strtolower', $this->db->getFieldNames('startup') ?: []);
            $startupCols  = ['edit_status', 'unlocked_by'];
            foreach ($startupCols as $col) {
                if (in_array(strtolower($col), $existingCols, true)) {
                    $this->forge->dropColumn('startup', $col);
                }
            }
        }

        $this->db->resetDataCache();
    }
}