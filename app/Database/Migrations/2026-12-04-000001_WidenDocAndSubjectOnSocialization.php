<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class WidenDocAndSubjectOnSocialization extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        if (! $this->db->tableExists('socialization_forms')) {
            return;
        }

        // Hapus index non-prefix pada document_no/subject agar MySQL/MariaDB tidak menolak VARCHAR -> TEXT (Error 1170)
        $indexes = $this->db->query("SHOW INDEX FROM `socialization_forms` WHERE `Column_name` IN ('document_no', 'subject')")->getResultArray();
        $dropped = [];
        foreach ($indexes as $idx) {
            $keyName = (string) ($idx['Key_name'] ?? '');
            if ($keyName !== '' && strtoupper($keyName) !== 'PRIMARY' && ! isset($dropped[$keyName])) {
                $safeKey = str_replace('`', '``', $keyName);
                $this->db->query("ALTER TABLE `socialization_forms` DROP INDEX `{$safeKey}`");
                $dropped[$keyName] = true;
            }
        }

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

        // Buat ulang index dengan prefix length (100) yang valid untuk kolom TEXT
        $hasDocIdx = $this->db->query("SHOW INDEX FROM `socialization_forms` WHERE `Key_name` = 'document_no'")->getResultArray();
        if (empty($hasDocIdx)) {
            $this->db->query("ALTER TABLE `socialization_forms` ADD INDEX `document_no` (`document_no`(100))");
        }

        $this->db->resetDataCache();
    }

    public function down()
    {
        $this->db->resetDataCache();

        if (! $this->db->tableExists('socialization_forms')) {
            return;
        }

        $indexes = $this->db->query("SHOW INDEX FROM `socialization_forms` WHERE `Column_name` IN ('document_no', 'subject')")->getResultArray();
        $dropped = [];
        foreach ($indexes as $idx) {
            $keyName = (string) ($idx['Key_name'] ?? '');
            if ($keyName !== '' && strtoupper($keyName) !== 'PRIMARY' && ! isset($dropped[$keyName])) {
                $safeKey = str_replace('`', '``', $keyName);
                $this->db->query("ALTER TABLE `socialization_forms` DROP INDEX `{$safeKey}`");
                $dropped[$keyName] = true;
            }
        }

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

        $hasDocIdx = $this->db->query("SHOW INDEX FROM `socialization_forms` WHERE `Key_name` = 'document_no'")->getResultArray();
        if (empty($hasDocIdx)) {
            $this->db->query("ALTER TABLE `socialization_forms` ADD INDEX `document_no` (`document_no`)");
        }

        $this->db->resetDataCache();
    }
}
