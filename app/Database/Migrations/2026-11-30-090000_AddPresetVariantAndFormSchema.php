<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPresetVariantAndFormSchema extends Migration
{
    public function up()
    {
        // 1. Tambahkan kolom preset_variant pada tabel transaksi (startup, production, foregoing)
        //    agar pilihan Varian / Tipe Chip tersimpan terpisah dan tidak menimpa kolom 'model' (Model Name)
        foreach (['startup', 'production', 'foregoing'] as $tbl) {
            if ($this->db->tableExists($tbl) && !$this->db->fieldExists('preset_variant', $tbl)) {
                $this->forge->addColumn($tbl, [
                    'preset_variant' => [
                        'type'       => 'VARCHAR',
                        'constraint' => 150,
                        'null'       => true,
                        'default'    => null,
                        'after'      => 'model',
                    ],
                ]);
            }
        }

        // 2. Pastikan kolom shift_rule pada form_parameters tercatat resmi di migrasi
        if ($this->db->tableExists('form_parameters') && !$this->db->fieldExists('shift_rule', 'form_parameters')) {
            $this->forge->addColumn('form_parameters', [
                'shift_rule' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => false,
                    'default'    => 'all',
                    'after'      => 'is_required',
                ],
            ]);
        }

        // 3. Pastikan kolom preset_config pada form_revisions tercatat resmi di migrasi
        if ($this->db->tableExists('form_revisions') && !$this->db->fieldExists('preset_config', 'form_revisions')) {
            $this->forge->addColumn('form_revisions', [
                'preset_config' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                    'default' => null,
                    'after' => 'catatan_sop',
                ],
            ]);
        }
    }

    public function down()
    {
        foreach (['startup', 'production', 'foregoing'] as $tbl) {
            if ($this->db->tableExists($tbl) && $this->db->fieldExists('preset_variant', $tbl)) {
                $this->forge->dropColumn($tbl, 'preset_variant');
            }
        }
        if ($this->db->tableExists('form_parameters') && $this->db->fieldExists('shift_rule', 'form_parameters')) {
            $this->forge->dropColumn('form_parameters', 'shift_rule');
        }
        if ($this->db->tableExists('form_revisions') && $this->db->fieldExists('preset_config', 'form_revisions')) {
            $this->forge->dropColumn('form_revisions', 'preset_config');
        }
    }
}
