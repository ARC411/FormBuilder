<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddImplRowsToSocialization extends Migration
{
    public function up()
    {
        $this->forge->addColumn('socialization_forms', [
            'impl_rows' => [
                'type'  => 'LONGTEXT',
                'null'  => true,
                'after' => 'implementation_record',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('socialization_forms', 'impl_rows');
    }
}
