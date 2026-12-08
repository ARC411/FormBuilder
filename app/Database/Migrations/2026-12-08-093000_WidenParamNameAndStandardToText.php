<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class WidenParamNameAndStandardToText extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        if (! $this->db->tableExists('form_parameters')) {
            return;
        }

        $fields = array_map('strtolower', $this->db->getFieldNames('form_parameters') ?: []);
        $modify = [];

        if (in_array('nama_parameter', $fields, true)) {
            $modify['nama_parameter'] = [
                'type' => 'TEXT',
                'null' => false,
            ];
        }

        if (in_array('standar_nilai', $fields, true)) {
            $modify['standar_nilai'] = [
                'type' => 'TEXT',
                'null' => true,
            ];
        }

        if (! empty($modify)) {
            $this->forge->modifyColumn('form_parameters', $modify);
            $this->db->resetDataCache();
        }
    }

    public function down()
    {
        $this->db->resetDataCache();

        if (! $this->db->tableExists('form_parameters')) {
            return;
        }

        $fields = array_map('strtolower', $this->db->getFieldNames('form_parameters') ?: []);
        $modify = [];

        if (in_array('nama_parameter', $fields, true)) {
            $modify['nama_parameter'] = [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => false,
            ];
        }

        if (in_array('standar_nilai', $fields, true)) {
            $modify['standar_nilai'] = [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ];
        }

        if (! empty($modify)) {
            $this->forge->modifyColumn('form_parameters', $modify);
            $this->db->resetDataCache();
        }
    }
}
