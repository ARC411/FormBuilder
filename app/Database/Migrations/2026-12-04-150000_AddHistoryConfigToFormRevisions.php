<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddHistoryConfigToFormRevisions extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('form_revisions') && !$this->db->fieldExists('history_config', 'form_revisions')) {
            $this->forge->addColumn('form_revisions', [
                'history_config' => [
                    'type'    => 'LONGTEXT',
                    'null'    => true,
                    'default' => null,
                    'after'   => 'preset_config',
                    'comment' => 'Konfigurasi JSON template output & kolom sistem History (Web, Excel, PDF)',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('form_revisions') && $this->db->fieldExists('history_config', 'form_revisions')) {
            $this->forge->dropColumn('form_revisions', 'history_config');
        }
    }
}
