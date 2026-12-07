<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddImplRowsToSocialization extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        if ($this->db->tableExists('socialization_forms')) {
            $existingCols = array_map('strtolower', $this->db->getFieldNames('socialization_forms') ?: []);

            if (! in_array('impl_rows', $existingCols, true)) {
                $field = [
                    'type' => 'LONGTEXT',
                    'null' => true,
                ];
                if (in_array('implementation_record', $existingCols, true)) {
                    $field['after'] = 'implementation_record';
                }

                $this->forge->addColumn('socialization_forms', ['impl_rows' => $field]);
                $this->db->resetDataCache();
            }
        }
    }

    public function down()
    {
        $this->db->resetDataCache();

        if ($this->db->tableExists('socialization_forms')) {
            $existingCols = array_map('strtolower', $this->db->getFieldNames('socialization_forms') ?: []);
            if (in_array('impl_rows', $existingCols, true)) {
                $this->forge->dropColumn('socialization_forms', 'impl_rows');
                $this->db->resetDataCache();
            }
        }
    }
}
