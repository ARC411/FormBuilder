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
        'socialization_note',
        'socialization_attachments',
        'exec_sec_head_empid',
        'exec_sec_head_email',
        'exec_notified_at',
        'exec_confirmed_date',
        'exec_confirmed_by_empid',
        'exec_confirmed_by_name',
        'exec_confirmed_at',
        'implementation_record',
        'impl_rows',
        'impl_submitted_at',
        'orig_sec_head_empid',
        'orig_sec_head_email',
        'orig_notified_at',
        'confirmed_date',
        'confirmed_by_empid',
        'confirmed_by_name',
        'confirmed_at',
        'qa_empids',
        'qa_email',
        'qa_notified_at',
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
     * Pastikan tabel socialization_forms & socialization_recipients beserta kolom workflow 6-tahap sudah ada.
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
                `socialization_note` LONGTEXT NULL,
                `socialization_attachments` LONGTEXT NULL,
                `exec_sec_head_email` VARCHAR(191) NULL,
                `exec_notified_at` DATETIME NULL,
                `exec_confirmed_date` DATE NULL,
                `exec_confirmed_by_empid` VARCHAR(50) NULL,
                `exec_confirmed_by_name` VARCHAR(150) NULL,
                `exec_confirmed_at` DATETIME NULL,
                `implementation_record` TEXT NULL,
                `impl_submitted_at` DATETIME NULL,
                `orig_sec_head_email` VARCHAR(191) NULL,
                `orig_notified_at` DATETIME NULL,
                `confirmed_date` DATE NULL,
                `confirmed_by_empid` VARCHAR(50) NULL,
                `confirmed_by_name` VARCHAR(150) NULL,
                `confirmed_at` DATETIME NULL,
                `qa_email` VARCHAR(191) NULL,
                `qa_notified_at` DATETIME NULL,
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

        // Pastikan kolom tambahan untuk workflow 6-tahap juga ditambahkan pada tabel yang sudah ada
        $existingCols = [];
        try {
            foreach ($db->getFieldNames('socialization_forms') as $col) {
                $existingCols[strtolower($col)] = true;
            }
        } catch (\Throwable $e) {
            log_message('error', 'Gagal cek kolom socialization_forms: ' . $e->getMessage());
        }

        $alterCols = [
            'socialization_note'        => "LONGTEXT NULL AFTER `socialization_date`",
            'socialization_attachments' => "LONGTEXT NULL AFTER `socialization_note`",
            'exec_sec_head_empid'       => "VARCHAR(50) NULL AFTER `socialization_attachments`",
            'exec_sec_head_email'     => "VARCHAR(191) NULL AFTER `exec_sec_head_empid`",
            'exec_notified_at'        => "DATETIME NULL AFTER `exec_sec_head_email`",
            'exec_confirmed_date'     => "DATE NULL AFTER `exec_notified_at`",
            'exec_confirmed_by_empid' => "VARCHAR(50) NULL AFTER `exec_confirmed_date`",
            'exec_confirmed_by_name'  => "VARCHAR(150) NULL AFTER `exec_confirmed_by_empid`",
            'exec_confirmed_at'       => "DATETIME NULL AFTER `exec_confirmed_by_name`",
            'impl_rows'               => "LONGTEXT NULL AFTER `implementation_record`",
            'impl_submitted_at'       => "DATETIME NULL AFTER `impl_rows`",
            'orig_sec_head_empid'     => "VARCHAR(50) NULL AFTER `impl_submitted_at`",
            'orig_sec_head_email'     => "VARCHAR(191) NULL AFTER `orig_sec_head_empid`",
            'orig_notified_at'        => "DATETIME NULL AFTER `orig_sec_head_email`",
            'qa_empids'               => "VARCHAR(255) NULL AFTER `confirmed_at`",
            'qa_email'                => "VARCHAR(191) NULL AFTER `qa_empids`",
            'qa_notified_at'          => "DATETIME NULL AFTER `qa_email`",
        ];

        foreach ($alterCols as $colName => $colDef) {
            if (!isset($existingCols[$colName])) {
                try {
                    $db->query("ALTER TABLE `socialization_forms` ADD COLUMN `{$colName}` {$colDef}");
                } catch (\Throwable $e) {
                    log_message('error', "Gagal tambah kolom {$colName}: " . $e->getMessage());
                }
            }
        }

        // Pastikan document_no, subject, dan qa_email bertipe TEXT agar menampung banyak dokumen / banyak email QA/QC tanpa terpotong
        try {
            $colMeta = $db->query("SHOW COLUMNS FROM `socialization_forms` WHERE Field IN ('document_no', 'subject', 'qa_email')")->getResultArray();
            foreach ($colMeta as $cm) {
                if (stripos((string) ($cm['Type'] ?? ''), 'text') === false) {
                    $field = $cm['Field'];
                    if ($field === 'document_no') {
                        try {
                            $db->query("ALTER TABLE `socialization_forms` DROP INDEX `idx_doc_no`");
                        } catch (\Throwable $ignore) {
                        }
                    }
                    $nullSql = ($field === 'qa_email') ? 'NULL' : 'NOT NULL';
                    $db->query("ALTER TABLE `socialization_forms` MODIFY COLUMN `{$field}` TEXT {$nullSql}");
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Gagal ubah tipe kolom document_no/subject/qa_email ke TEXT: ' . $e->getMessage());
        }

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

    /**
     * Ambil form khusus milik Originator tertentu (untuk halaman Monitoring Originator).
     */
    public function getByCreatorWithSummary(string $empid): array
    {
        return $this->db->table('socialization_forms f')
            ->select('f.*, COUNT(r.id) AS total_recipients, SUM(CASE WHEN r.is_signed = 1 THEN 1 ELSE 0 END) AS signed_recipients')
            ->join('socialization_recipients r', 'r.form_id = f.id', 'left')
            ->where('f.created_by_empid', $empid)
            ->groupBy('f.id')
            ->orderBy('f.created_at', 'DESC')
            ->get()
            ->getResultArray();
    }
}
