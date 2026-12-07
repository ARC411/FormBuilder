<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class WidenDocAndSubjectOnSocialization extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('socialization_forms', [
            'document_no' => [
                'type' => 'TEXT',
                'null' => false,
            ],
            'subject' => [
                'type' => 'TEXT',
                'null' => false,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->modifyColumn('socialization_forms', [
            'document_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'subject' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => false,
            ],
        ]);
    }
}
