<?php

namespace App\Models;

use CodeIgniter\Model;

class LongHolidayModel extends Model
{
    protected $table            = 'long_holidays';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;

    protected $allowedFields    = [
        'start_date',
        'end_date',
        'note',
        'created_by_empid',
        'created_by_name',
        'updated_by_empid',
        'updated_by_name',
        'last_synced_date',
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

            $db->query("CREATE TABLE IF NOT EXISTS `long_holidays` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `start_date` DATE NOT NULL,
                `end_date` DATE NOT NULL,
                `note` VARCHAR(100) NOT NULL DEFAULT 'Hari libur',
                `created_by_empid` VARCHAR(50) NOT NULL,
                `created_by_name` VARCHAR(100) NULL DEFAULT NULL,
                `updated_by_empid` VARCHAR(50) NULL DEFAULT NULL,
                `updated_by_name` VARCHAR(100) NULL DEFAULT NULL,
                `last_synced_date` DATE NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                INDEX `idx_long_holidays_dates` (`start_date`, `end_date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

            if ($db->tableExists('startup')) {
                if (!$db->fieldExists('is_auto_holiday', 'startup')) {
                    $db->query("ALTER TABLE `startup` ADD COLUMN `is_auto_holiday` TINYINT(1) NOT NULL DEFAULT 0 AFTER `weekly_id`");
                }
                if (!$db->fieldExists('holiday_id', 'startup')) {
                    $db->query("ALTER TABLE `startup` ADD COLUMN `holiday_id` INT UNSIGNED NULL DEFAULT NULL AFTER `is_auto_holiday`");
                }
                $idxRow = $db->query(
                    "SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'startup' AND INDEX_NAME = 'idx_startup_auto_holiday'"
                )->getRowArray();
                if (empty($idxRow) || (int)($idxRow['cnt'] ?? 0) === 0) {
                    $db->query("ALTER TABLE `startup` ADD INDEX `idx_startup_auto_holiday` (`is_auto_holiday`, `holiday_id`, `work_date`)");
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'LongHolidayModel::ensureSchema error: ' . $e->getMessage());
        }
    }

    /**
     * Ambil seluruh jadwal libur panjang diurutkan dari tanggal mulai terbaru.
     */
    public function getAllSchedules(): array
    {
        return $this->orderBy('start_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll();
    }

    /**
     * Ambil ringkasan jadwal yang sedang aktif hari ini dan jadwal mendatang terdekat.
     */
    public function getActiveAndUpcomingSummary(?string $todayOp = null): array
    {
        helper('workdate');
        $today = $todayOp ?: getOperationalTodayYmd();

        $active = $this->where('start_date <=', $today)
            ->where('end_date >=', $today)
            ->orderBy('start_date', 'ASC')
            ->orderBy('id', 'DESC')
            ->findAll();

        $upcoming = $this->where('start_date >', $today)
            ->orderBy('start_date', 'ASC')
            ->orderBy('id', 'DESC')
            ->first();

        return [
            'today_op' => $today,
            'active'   => $active,
            'upcoming' => $upcoming ?: null,
        ];
    }
}
