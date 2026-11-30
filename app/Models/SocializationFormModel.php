<?php

namespace App\Models;

use CodeIgniter\Model;

class SocializationFormModel extends Model
{
    protected $table            = 'socialization_forms';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'doc_types',
        'document_no',
        'subject',
        'originator',
        'effective_date',
        'drf_date',
        'affected_docs',
        'method',
        'method_other',
        'trainer_name',
        'trainer_empid',
        'socialization_date',
        'implementation_record',
        'confirmed_date',
        'confirmed_by_empid',
        'confirmed_by_name',
        'confirmed_at',
        'return_doc_control_date',
        'return_doc_control_by_empid',
        'return_doc_control_by_name',
        'return_doc_control_at',
        'model_name',
        'lot_number',
        'remarks',
        'status',
        'created_by_empid',
        'created_by_name',
    ];

    /**
     * Pastikan tabel socialization_forms dan socialization_recipients sudah ada di database.
     */
    public static function ensureTables(): void
    {
        $db = \Config\Database::connect();

        $db->query("
            CREATE TABLE IF NOT EXISTS `socialization_forms` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `doc_types` VARCHAR(255) NULL,
                `document_no` VARCHAR(100) NOT NULL,
                `subject` VARCHAR(255) NOT NULL,
                `originator` VARCHAR(150) NOT NULL,
                `effective_date` DATE NULL,
                `drf_date` DATE NULL,
                `affected_docs` VARCHAR(255) NULL,
                `method` VARCHAR(100) NULL,
                `method_other` VARCHAR(255) NULL,
                `trainer_name` VARCHAR(150) NULL,
                `trainer_empid` VARCHAR(50) NULL,
                `socialization_date` DATE NULL,
                `implementation_record` TEXT NULL,
                `confirmed_date` DATE NULL,
                `confirmed_by_empid` VARCHAR(50) NULL,
                `confirmed_by_name` VARCHAR(150) NULL,
                `confirmed_at` DATETIME NULL,
                `return_doc_control_date` DATE NULL,
                `return_doc_control_by_empid` VARCHAR(50) NULL,
                `return_doc_control_by_name` VARCHAR(150) NULL,
                `return_doc_control_at` DATETIME NULL,
                `model_name` VARCHAR(150) NULL,
                `lot_number` VARCHAR(150) NULL,
                `remarks` VARCHAR(255) NULL,
                `status` VARCHAR(30) NOT NULL DEFAULT 'OPEN',
                `created_by_empid` VARCHAR(50) NOT NULL,
                `created_by_name` VARCHAR(150) NOT NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_doc_no` (`document_no`),
                KEY `idx_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");

        $db->query("
            CREATE TABLE IF NOT EXISTS `socialization_recipients` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `form_id` INT(11) UNSIGNED NOT NULL,
                `seq_no` INT(5) NOT NULL DEFAULT 1,
                `name` VARCHAR(150) NOT NULL,
                `emp_no` VARCHAR(50) NOT NULL,
                `wg` VARCHAR(100) NULL,
                `is_signed` TINYINT(1) NOT NULL DEFAULT 0,
                `signed_at` DATETIME NULL,
                `signed_by_empid` VARCHAR(50) NULL,
                `created_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_form_id` (`form_id`),
                KEY `idx_emp_no` (`emp_no`),
                CONSTRAINT `fk_socialization_recipients_form`
                    FOREIGN KEY (`form_id`) REFERENCES `socialization_forms` (`id`)
                    ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
    }

    /**
     * Ambil seluruh form beserta ringkasan jumlah peserta dan jumlah yang sudah stempel.
     */
    public function getAllWithSummary(): array
    {
        return $this->db->table('socialization_forms f')
            ->select('f.*, COUNT(r.id) AS total_recipients, SUM(CASE WHEN r.is_signed = 1 THEN 1 ELSE 0 END) AS signed_recipients')
            ->join('socialization_recipients r', 'r.form_id = f.id', 'left')
            ->groupBy('f.id')
            ->orderBy('f.created_at', 'DESC')
            ->get()
            ->getResultArray();
    }
}
