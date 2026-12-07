<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class StripRevisionSuffixFromDocno extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        // Daftar tabel master & transaksi yang memiliki kolom docno
        $tables = ['proses', 'checksheet', 'startup', 'production', 'foregoing'];

        foreach ($tables as $table) {
            if (! $this->db->tableExists($table)) {
                continue;
            }

            $existingCols = array_map('strtolower', $this->db->getFieldNames($table) ?: []);
            $docCol       = in_array('docno', $existingCols, true)
                ? 'docno'
                : (in_array('doc_no', $existingCols, true) ? 'doc_no' : null);

            if ($docCol === null) {
                continue;
            }

            // 1. Pengaman: jika kolom revisi masih kosong/NULL/'-', selamatkan dulu angka ekor revisi dari docno
            if (in_array('revisi', $existingCols, true)) {
                $this->db->query("
                    UPDATE `{$table}`
                    SET `revisi` = SUBSTRING_INDEX(TRIM(`{$docCol}`), '-', -1)
                    WHERE (`revisi` IS NULL OR TRIM(`revisi`) = '' OR TRIM(`revisi`) = '-')
                      AND `{$docCol}` IS NOT NULL
                      AND TRIM(`{$docCol}`) LIKE '%-%-%-%'
                      AND SUBSTRING_INDEX(TRIM(`{$docCol}`), '-', -1) REGEXP '^[0-9]+$'
                ");
            }

            // 2. Hapus bagian ekor revisi pada docno (contoh: 'FF-D2-001-12' -> 'FF-D2-001')
            //    Hanya memotong segmen ke-4 (atau lebih) yang berupa angka agar kode 3 segmen seperti 'FF-D2-001' tetap utuh.
            $this->db->query("
                UPDATE `{$table}`
                SET `{$docCol}` = LEFT(
                    TRIM(`{$docCol}`),
                    CHAR_LENGTH(TRIM(`{$docCol}`)) - CHAR_LENGTH(SUBSTRING_INDEX(TRIM(`{$docCol}`), '-', -1)) - 1
                )
                WHERE `{$docCol}` IS NOT NULL
                  AND TRIM(`{$docCol}`) LIKE '%-%-%-%'
                  AND SUBSTRING_INDEX(TRIM(`{$docCol}`), '-', -1) REGEXP '^[0-9]+$'
            ");
        }
    }

    public function down()
    {
        // Sengaja dikosongkan agar pembersihan docno tidak menimpa data yang sejak awal tidak memiliki ekor revisi.
        // Nilai revisi tetap tersimpan aman di kolom `revisi`.
    }
}
