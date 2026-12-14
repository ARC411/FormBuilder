<?php

namespace App\Models;

use CodeIgniter\Model;

class LotListModel extends Model
{
    protected $table            = 'lot_list';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;

    protected $allowedFields    = [
        'device',
        'process_code',
        'lot_number',
        'created_by',
        'created_at',
        'updated_at',
    ];

    private static bool $schemaChecked = false;

    public function __construct()
    {
        parent::__construct();
        $this->ensureSchema();
    }

    public function ensureSchema(): void
    {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;

        try {
            $db = \Config\Database::connect();
            if ($db) {
                $db->query("CREATE TABLE IF NOT EXISTS `lot_list` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `device` VARCHAR(50) NOT NULL DEFAULT '',
                    `process_code` VARCHAR(50) NOT NULL DEFAULT '',
                    `lot_number` VARCHAR(100) NOT NULL,
                    `created_by` VARCHAR(50) NULL DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_lot_device` (`device`, `lot_number`),
                    INDEX `idx_lot_number` (`lot_number`),
                    INDEX `idx_lot_created` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
            }
        } catch (\Throwable $e) {
            log_message('error', 'LotListModel::ensureSchema error: ' . $e->getMessage());
        }
    }

    /**
     * Mendaftarkan Lot Number baru ke master lot_list (per device).
     *
     * @return array{status:string, lot_number:string}
     */
    public function registerLot(string $device, string $processCode, string $lotNumber, string $createdBy = ''): array
    {
        $deviceNorm  = strtolower(trim($device));
        $processNorm = strtolower(trim($processCode));
        $lotNorm     = strtoupper(trim($lotNumber));

        if ($lotNorm === '' || $lotNorm === '-') {
            return ['status' => 'ignored', 'lot_number' => $lotNorm];
        }

        if ($deviceNorm === '' && $processNorm !== '' && strpos($processNorm, '-') !== false) {
            $deviceNorm = strtolower(trim(explode('-', $processNorm)[0]));
        }

        $existing = $this->where('device', $deviceNorm)
            ->where('lot_number', $lotNorm)
            ->first();

        if ($existing) {
            return ['status' => 'exists', 'lot_number' => $lotNorm];
        }

        try {
            $this->insert([
                'device'       => $deviceNorm,
                'process_code' => $processNorm,
                'lot_number'   => $lotNorm,
                'created_by'   => trim($createdBy) !== '' ? trim($createdBy) : null,
            ]);
            return ['status' => 'registered', 'lot_number' => $lotNorm];
        } catch (\Throwable $e) {
            // Handle concurrent insert race gracefully
            $retry = $this->where('device', $deviceNorm)
                ->where('lot_number', $lotNorm)
                ->first();
            if ($retry) {
                return ['status' => 'exists', 'lot_number' => $lotNorm];
            }
            throw $e;
        }
    }
}
