<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddMaterialColumnsToSocialization extends Migration
{
    public function up()
    {
        $fieldsToAdd = [];

        if (!$this->db->fieldExists('socialization_note', 'socialization_forms')) {
            $fieldsToAdd['socialization_note'] = [
                'type'  => 'LONGTEXT',
                'null'  => true,
                'after' => 'socialization_date',
            ];
        }

        if (!$this->db->fieldExists('socialization_attachments', 'socialization_forms')) {
            $fieldsToAdd['socialization_attachments'] = [
                'type'  => 'LONGTEXT',
                'null'  => true,
                'after' => 'socialization_note',
            ];
        }

        if (!empty($fieldsToAdd)) {
            $this->forge->addColumn('socialization_forms', $fieldsToAdd);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('socialization_attachments', 'socialization_forms')) {
            $this->forge->dropColumn('socialization_forms', 'socialization_attachments');
        }
        if ($this->db->fieldExists('socialization_note', 'socialization_forms')) {
            $this->forge->dropColumn('socialization_forms', 'socialization_note');
        }
    }
}
