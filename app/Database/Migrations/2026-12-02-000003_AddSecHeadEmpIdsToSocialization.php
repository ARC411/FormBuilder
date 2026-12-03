<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSecHeadEmpIdsToSocialization extends Migration
{
    public function up()
    {
        $this->forge->addColumn('socialization_forms', [
            'exec_sec_head_empid' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'after'      => 'socialization_date',
            ],
            'orig_sec_head_empid' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'after'      => 'impl_submitted_at',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('socialization_forms', [
            'exec_sec_head_empid',
            'orig_sec_head_empid',
        ]);
    }
}
