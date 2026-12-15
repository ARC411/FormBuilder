<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddQaEmpIdsToSocialization extends Migration
{
    public function up()
    {
        $this->forge->addColumn('socialization_forms', [
            'qa_empids' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'confirmed_at',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('socialization_forms', 'qa_empids');
    }
}
