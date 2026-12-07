<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSocializationTables extends Migration
{
    public function up()
    {
        // 1. Tabel utama Form Sosialisasi (EC-EG-001)
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'doc_types' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'document_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'subject' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'originator' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'effective_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'drf_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'affected_docs' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'method' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'method_other' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'trainer_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'trainer_empid' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'socialization_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'implementation_record' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'confirmed_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'confirmed_by_empid' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'confirmed_by_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'confirmed_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'return_doc_control_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'return_doc_control_by_empid' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'return_doc_control_by_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'return_doc_control_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'model_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'lot_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'remarks' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'default'    => 'OPEN',
            ],
            'created_by_empid' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'created_by_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('document_no');
        $this->forge->addKey('status');
        $this->forge->createTable('socialization_forms', true);

        // 2. Tabel daftar penerima sosialisasi & stempel tanda tangan
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'form_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'seq_no' => [
                'type'       => 'INT',
                'constraint' => 5,
                'default'    => 1,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'emp_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'wg' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'is_signed' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'signed_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'signed_by_empid' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('form_id');
        $this->forge->addKey('emp_no');
        $this->forge->addForeignKey('form_id', 'socialization_forms', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('socialization_recipients', true);
        $this->db->resetDataCache();
    }

    public function down()
    {
        $this->forge->dropTable('socialization_recipients', true);
        $this->forge->dropTable('socialization_forms', true);
        $this->db->resetDataCache();
    }
}
