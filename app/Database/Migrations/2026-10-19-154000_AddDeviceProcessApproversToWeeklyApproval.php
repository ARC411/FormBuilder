<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDeviceProcessApproversToWeeklyApproval extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        if (! $this->db->tableExists('weekly_approvals')) {
            return;
        }

        $fields = [
            'device' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'after'      => 'id',
            ],
            'process' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'after'      => 'device',
            ],
            'approver_qc' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'after'      => 'status_qc',
            ],
            'date_qc' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'approver_qc',
            ],
            'approver_production' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'after'      => 'status_production',
            ],
            'date_production' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'approver_production',
            ],
        ];

        $existingCols = array_map('strtolower', $this->db->getFieldNames('weekly_approvals') ?: []);

        foreach ($fields as $colName => $colDef) {
            if (in_array(strtolower($colName), $existingCols, true)) {
                continue;
            }
            if (isset($colDef['after']) && ! in_array(strtolower($colDef['after']), $existingCols, true)) {
                unset($colDef['after']);
            }
            $this->forge->addColumn('weekly_approvals', [$colName => $colDef]);
            $existingCols[] = strtolower($colName);
        }

        $this->db->resetDataCache();
    }

    public function down()
    {
        $this->db->resetDataCache();

        if (! $this->db->tableExists('weekly_approvals')) {
            return;
        }

        $existingCols = array_map('strtolower', $this->db->getFieldNames('weekly_approvals') ?: []);
        $columns      = ['device', 'process', 'approver_qc', 'date_qc', 'approver_production', 'date_production'];
        foreach ($columns as $col) {
            if (in_array(strtolower($col), $existingCols, true)) {
                $this->forge->dropColumn('weekly_approvals', $col);
            }
        }

        $this->db->resetDataCache();
    }
}