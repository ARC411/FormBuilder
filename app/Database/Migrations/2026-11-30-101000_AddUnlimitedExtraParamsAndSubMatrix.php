<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUnlimitedExtraParamsAndSubMatrix extends Migration
{
    public function up()
    {
        // 1. Tambahkan kolom extra_params (JSON overflow) pada tabel startup, production, dan foregoing
        //    agar kapasitas parameter menjadi UNLIMITED (par001..par046 native tetap utuh, par047+ otomatis masuk extra_params)
        $tablesAfter = [
            'startup'    => 'par046',
            'production' => 'par045',
            'foregoing'  => 'par042',
        ];

        foreach ($tablesAfter as $tbl => $afterCol) {
            if ($this->db->tableExists($tbl) && !$this->db->fieldExists('extra_params', $tbl)) {
                $colDef = [
                    'type'    => 'LONGTEXT',
                    'null'    => true,
                    'default' => null,
                ];
                if ($this->db->fieldExists($afterCol, $tbl)) {
                    $colDef['after'] = $afterCol;
                }
                $this->forge->addColumn($tbl, ['extra_params' => $colDef]);
            }
        }

        // 2. Tambahkan kolom matrix_config (JSON konfigurasi sub-kolom menyamping) pada form_parameters
        //    untuk mendukung Blok Sub-Matriks Multi-Kolom (1 atau 2 tingkat header) di dalam Startup Menurun
        if ($this->db->tableExists('form_parameters') && !$this->db->fieldExists('matrix_config', 'form_parameters')) {
            $colDef = [
                'type'    => 'LONGTEXT',
                'null'    => true,
                'default' => null,
            ];
            if ($this->db->fieldExists('shift_rule', 'form_parameters')) {
                $colDef['after'] = 'shift_rule';
            }
            $this->forge->addColumn('form_parameters', ['matrix_config' => $colDef]);
        }
    }

    public function down()
    {
        foreach (['startup', 'production', 'foregoing'] as $tbl) {
            if ($this->db->tableExists($tbl) && $this->db->fieldExists('extra_params', $tbl)) {
                $this->forge->dropColumn($tbl, 'extra_params');
            }
        }

        if ($this->db->tableExists('form_parameters') && $this->db->fieldExists('matrix_config', 'form_parameters')) {
            $this->forge->dropColumn('form_parameters', 'matrix_config');
        }
    }
}
