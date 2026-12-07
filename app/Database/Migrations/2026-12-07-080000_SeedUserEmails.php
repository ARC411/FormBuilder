<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class SeedUserEmails extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        // Pastikan tabel users ada sebelum sinkronisasi email
        if (! $this->db->tableExists('users')) {
            $this->forge->addField([
                'id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'username' => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => ''],
                'name'     => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => ''],
                'email'    => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => ''],
                'password' => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => ''],
                'section'  => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => ''],
                'state'    => ['type' => 'VARCHAR', 'constraint' => 15, 'default' => ''],
                'level'    => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('section');
            $this->forge->createTable('users', true);
            $this->db->resetDataCache();
        }

        $existingCols = array_map('strtolower', $this->db->getFieldNames('users') ?: []);
        if (! in_array('email', $existingCols, true)) {
            $this->forge->addColumn('users', [
                'email' => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => '', 'after' => 'name'],
            ]);
            $this->db->resetDataCache();
        }

        // Sinkronisasi 81 data email user (upsert tanpa mengubah password eksisting)
        $users = [
            ['username' => '001946', 'name' => 'Iwan Martanto', 'email' => 'iwan.martanto@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Approver', 'level' => 7],
            ['username' => '002260', 'name' => 'Dona Alatiful Chobir', 'email' => 'dona.alatifulchobir@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Originator', 'level' => 2],
            ['username' => 'admin_mis', 'name' => 'Administrator', 'email' => 'mis@fti-foxconn.com', 'section' => 'Management Information System', 'state' => 'Admin', 'level' => 3],
            ['username' => '000642', 'name' => 'Suhenda', 'email' => 'suhenda@fti-foxconn.com', 'section' => 'Production Section', 'state' => 'Originator', 'level' => 5],
            ['username' => '001947', 'name' => 'Gatot Christyana', 'email' => 'gatot.christyana@fti-foxconn.com', 'section' => 'Production Section', 'state' => 'Approver', 'level' => 8],
            ['username' => '000045', 'name' => 'Vica Andrianto', 'email' => 'vica.andrianto@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Approver', 'level' => 7],
            ['username' => '001840', 'name' => 'Ani Juni Astuti', 'email' => 'ani.juniastuti@fti-foxconn.com', 'section' => 'QC', 'state' => 'Approver', 'level' => 4],
            ['username' => '002187', 'name' => 'Tri Pambudi', 'email' => 'pambudi.tri@fti-foxconn.com', 'section' => 'GA and Personnel Section', 'state' => 'Approver', 'level' => 8],
            ['username' => '003429', 'name' => 'M. Yusup AL', 'email' => 'yusup.alhusaeni@fti-foxconn.com', 'section' => 'Management Information System', 'state' => 'Originator', 'level' => 4],
            ['username' => '001427', 'name' => 'Abdul Manan', 'email' => 'abdul.manan@fti-foxconn.com', 'section' => 'Exim Control', 'state' => 'Approver', 'level' => 6],
            ['username' => '000664', 'name' => 'Endah Karyani', 'email' => 'endah.karyani@fti-foxconn.com', 'section' => 'Business Management', 'state' => 'Originator', 'level' => 4],
            ['username' => '000424', 'name' => 'Dedi Eka Putra', 'email' => 'dedi.ekaputranz@fti-foxconn.com', 'section' => 'Production Sales Control Section', 'state' => 'Approver', 'level' => 7],
            ['username' => '000322', 'name' => 'Dedet Mardani', 'email' => 'dedet.mardani@fti-foxconn.com', 'section' => 'Maintenance Section', 'state' => 'Approver', 'level' => 7],
            ['username' => '000053', 'name' => 'Afvandri Tamsin', 'email' => 'afvandri.tamsin@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Approver', 'level' => 8],
            ['username' => '000066', 'name' => 'Hendry Haryadi', 'email' => 'hendry.hariadi@fti-foxconn.com', 'section' => 'Purchasing and MC Section', 'state' => 'Approver', 'level' => 8],
            ['username' => '000033', 'name' => 'Irvan Aldi', 'email' => 'irvan.aldi@fti-foxconn.com', 'section' => 'Business Management', 'state' => 'Approver', 'level' => 7],
            ['username' => '000032', 'name' => 'Ridwan Walangadi', 'email' => 'ridwan.walangadi@fti-foxconn.com', 'section' => 'Production Section', 'state' => 'Approver', 'level' => 9],
            ['username' => '000043', 'name' => 'Kosnurdin', 'email' => 'kosnurdin.sidjoko@fti-foxconn.com', 'section' => 'QA Section', 'state' => 'Approver', 'level' => 8],
            ['username' => '002162', 'name' => 'Rahmat Priyo Utomo', 'email' => 'rahmat.utomo@fti-foxconn.com', 'section' => 'Accounting Section', 'state' => 'Approver', 'level' => 8],
            ['username' => '000000', 'name' => 'Common User', 'email' => 'mis@fti-foxconn.com', 'section' => 'Common User', 'state' => '4', 'level' => 3],
            ['username' => 'admin', 'name' => 'admin DC', 'email' => 'kosnurdin.sidjoko@fti-foxconn.com', 'section' => 'QA Section', 'state' => 'Admin', 'level' => 8],
            ['username' => '000065', 'name' => 'Raja Lambok', 'email' => 'raja.lamboklumbantoruan@fti-foxconn.com', 'section' => 'FCS Group', 'state' => 'Approver', 'level' => 7],
            ['username' => '000366', 'name' => 'Sunarini', 'email' => 'sunarini@fti-foxconn.com', 'section' => 'Accounting Section', 'state' => 'Originator', 'level' => 5],
            ['username' => '002138', 'name' => 'Suhanto', 'email' => 'suhanto@fti-foxconn.com', 'section' => 'Purchasing and MC Section', 'state' => 'Originator', 'level' => 3],
            ['username' => '001240', 'name' => 'Hendi', 'email' => 'hendi.suhendar@fti-foxconn.com', 'section' => 'Purchasing and MC Section', 'state' => 'Originator', 'level' => 6],
            ['username' => '001891', 'name' => 'M. Ahdiat', 'email' => 'muhammad.ahdiat@fti-foxconn.com', 'section' => 'Purchasing and MC Section', 'state' => 'Originator', 'level' => 4],
            ['username' => '001966', 'name' => 'Jejen Jaelani', 'email' => 'jejen.jaelani@fti-foxconn.com', 'section' => 'Purchasing and MC Section', 'state' => 'Approver', 'level' => 6],
            ['username' => '002456', 'name' => 'M. Nurudin', 'email' => 'ahmad.nurudin@fti-foxconn.com', 'section' => 'Product Warehouse Control', 'state' => 'Originator', 'level' => 8],
            ['username' => '000814', 'name' => 'Yudhie S.', 'email' => 'yudhie.sukendar@fti-foxconn.com', 'section' => 'Production Section', 'state' => 'Originator', 'level' => 5],
            ['username' => '002425', 'name' => 'Dhendy Indra Kusuma', 'email' => 'dhendy.indrakusuma@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Approver', 'level' => 4],
            ['username' => '000628', 'name' => 'Riza F.', 'email' => 'riza.fahrizal@fti-foxconn.com', 'section' => 'Production Section', 'state' => 'Approver', 'level' => 6],
            ['username' => '002798', 'name' => 'Cicih', 'email' => 'qa.01@fti-foxconn.com', 'section' => 'QA Section', 'state' => 'Admin', 'level' => 1],
            ['username' => '003808', 'name' => 'Dwi Aprilia', 'email' => 'dwi.aprilia@fti-foxconn.com', 'section' => 'Accounting Section', 'state' => 'Originator', 'level' => 5],
            ['username' => '003903', 'name' => 'Pangaribawa M.', 'email' => 'pangaribawa.magha@fti-foxconn.com', 'section' => 'GA and Personnel Section', 'state' => 'Originator', 'level' => 4],
            ['username' => '003366', 'name' => 'Mokhammad Yusuf', 'email' => 'mokhamad.yusuf@fti-foxconn.com', 'section' => 'Management Information System', 'state' => 'Approver', 'level' => 6],
            ['username' => '004418', 'name' => 'Zaenal A.', 'email' => 'zaenal.arivhin@fti-foxconn.com', 'section' => 'FCS Group', 'state' => 'Originator', 'level' => 8],
            ['username' => '001955', 'name' => 'Dony Subiyantoro', 'email' => 'dony.subiyantoro@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Originator', 'level' => 4],
            ['username' => '001773', 'name' => 'Budi Basuki', 'email' => 'budi.basukirochmad@fti-foxconn.com', 'section' => 'Production Section', 'state' => 'Approver', 'level' => 6],
            ['username' => '002047', 'name' => 'Puput Kurniawan', 'email' => 'puput.kurniawan@fti-foxconn.com', 'section' => 'Accounting Section', 'state' => 'Approver', 'level' => 5],
            ['username' => '004420', 'name' => 'Roni Surahman', 'email' => 'roni.surahman@fti-foxconn.com', 'section' => 'Exim Control', 'state' => 'Originator', 'level' => 8],
            ['username' => '000308', 'name' => 'Suwarsih', 'email' => 'suwarsih@fti-foxconn.com', 'section' => 'Purchasing and MC Section', 'state' => 'Originator', 'level' => 5],
            ['username' => '004465', 'name' => 'Siti Layla Karimah', 'email' => 'siti.laylakarimah@fti-foxconn.com', 'section' => 'GA and Personnel Section', 'state' => 'Originator', 'level' => 1],
            ['username' => '002029', 'name' => 'Ahmad Haoni', 'email' => 'ahmad.haoni@fti-foxconn.com', 'section' => 'Production Sales Control Section', 'state' => 'Originator', 'level' => 1],
            ['username' => '003818', 'name' => 'Adam Malik F', 'email' => 'adam.malikfakhruddin@fti-foxconn.com', 'section' => 'Production Sales Control Section', 'state' => 'Approver', 'level' => 3],
            ['username' => '002093', 'name' => 'M. Idhar', 'email' => 'm.idharidrus@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Approver', 'level' => 6],
            ['username' => '0034291', 'name' => 'Muhamad Yusup AL', 'email' => 'yusup.alhusaeni@fti-foxconn.com', 'section' => 'Management Information System', 'state' => 'Approver', 'level' => 6],
            ['username' => '004564', 'name' => 'Prastika Wijayanti', 'email' => 'prastika.wijayanti@fti-foxconn.com', 'section' => 'GA and Personnel Section', 'state' => 'Originator', 'level' => 6],
            ['username' => '11', 'name' => 'javier', 'email' => 'javieramanullah2@gmail.com', 'section' => 'Management Information System', 'state' => 'Admin', 'level' => 99],
            ['username' => '001100', 'name' => 'Abdul Rachman', 'email' => 'abdul.rachman@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Originator', 'level' => 12],
            ['username' => '001264', 'name' => 'Abdul Rozak Chaidir', 'email' => 'abdul.rozakchaidir@fti-foxconn.com', 'section' => 'Production Section', 'state' => 'Approver', 'level' => 7],
            ['username' => '003763', 'name' => 'Adi Andriawan', 'email' => 'adi.andriawan@fti-foxconn.com', 'section' => 'Accounting Section', 'state' => 'Approver', 'level' => 7],
            ['username' => '003226', 'name' => 'Adi Triyanto', 'email' => 'qc.calibration@fti-foxconn.com', 'section' => 'QC', 'state' => 'Originator', 'level' => 18],
            ['username' => '002088', 'name' => 'Agus Kurnia Gumara', 'email' => 'agus.kurniagumara@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Approver', 'level' => 6],
            ['username' => '002279', 'name' => 'Ahmad Hidayat', 'email' => 'ahmad.hidayat@fti-foxconn.com', 'section' => 'QC', 'state' => 'Originator', 'level' => 15],
            ['username' => '000907', 'name' => 'Andri Maryadi', 'email' => 'andri.maryadi@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Approver', 'level' => 7],
            ['username' => '004512', 'name' => 'Angga Dwi Pratamaputra', 'email' => 'angga.dwipratamaputra@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Originator', 'level' => 12],
            ['username' => '001077', 'name' => 'Asep Iwan Setiawan', 'email' => 'asep.iwansetiawan@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Originator', 'level' => 16],
            ['username' => '001998', 'name' => 'Bambang Nurdiansah', 'email' => 'bambang.nurdiansah@fti-foxconn.com', 'section' => 'Production Section', 'state' => 'Originator', 'level' => 14],
            ['username' => '001978', 'name' => 'Dedi Findra', 'email' => 'dedi.findra@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Originator', 'level' => 16],
            ['username' => '000533', 'name' => 'Dedi Mulyadi', 'email' => 'dedi.mulyadi@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Approver', 'level' => 6],
            ['username' => '000475', 'name' => 'Diana Marliana', 'email' => 'frame.laser18vis@fti-foxconn.com', 'section' => 'Production Section', 'state' => 'Originator', 'level' => 14],
            ['username' => '000528', 'name' => 'Dulhadi', 'email' => 'dulhadi@fti-foxconn.com', 'section' => 'Production Section', 'state' => 'Approver', 'level' => 7],
            ['username' => '004085', 'name' => 'Dwi Muntahar', 'email' => 'dwi.muntahar@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Approver', 'level' => 7],
            ['username' => '000096', 'name' => 'Eko Hartono', 'email' => 'eko.hartono@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Approver', 'level' => 7],
            ['username' => '000804', 'name' => 'Harly', 'email' => 'harly@fti-foxconn.com', 'section' => 'Production Section', 'state' => 'Originator', 'level' => 10],
            ['username' => '004515', 'name' => 'Husen Prabowo Hutomo', 'email' => 'husen.prabowohutomo@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Originator', 'level' => 16],
            ['username' => '002181', 'name' => 'Muhammad Zainal Muttaqin', 'email' => 'muhammad.zainal@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Approver', 'level' => 6],
            ['username' => '003368', 'name' => 'Mei Kristiani', 'email' => 'mei.kristiani@fti-foxconn.com', 'section' => 'GA and Personnel Section', 'state' => 'Originator', 'level' => 8],
            ['username' => '004513', 'name' => 'Mohamad Irwansah', 'email' => 'mohamad.irwansah@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Originator', 'level' => 12],
            ['username' => '004514', 'name' => 'Muhammad Irfan Muslimin', 'email' => 'muhammad.irfanmuslimin@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Originator', 'level' => 17],
            ['username' => '000098', 'name' => 'Mustakim', 'email' => 'mustakim@fti-foxconn.com', 'section' => 'Production Sales Control Section', 'state' => 'Approver', 'level' => 7],
            ['username' => '002437', 'name' => 'Nanang Aryanto', 'email' => 'nanang.aryanto@fti-foxconn.com', 'section' => 'Product Warehouse Control', 'state' => 'Originator', 'level' => 13],
            ['username' => '001740', 'name' => 'Nanang Setiawan', 'email' => 'nanang.setiawan@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Approver', 'level' => 7],
            ['username' => '002734', 'name' => 'Rena Enggar Negawati', 'email' => 'qc.incoming@fti-foxconn.com', 'section' => 'QC', 'state' => 'Originator', 'level' => 18],
            ['username' => '003242', 'name' => 'Rifqi Nurhidayat', 'email' => 'rifqi.nurhidayat@fti-foxconn.com', 'section' => 'Production Section', 'state' => 'Originator', 'level' => 14],
            ['username' => '000292', 'name' => 'Siti Nur Anaini', 'email' => 'frame.laser18@fti-foxconn.com', 'section' => 'Production Section', 'state' => 'Originator', 'level' => 14],
            ['username' => '001941', 'name' => 'Sukra', 'email' => 'sukra@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Originator', 'level' => 16],
            ['username' => '000130', 'name' => 'Sunarto', 'email' => 'single.laser56@fti-foxconn.com', 'section' => 'Production Section', 'state' => 'Originator', 'level' => 14],
            ['username' => '000075', 'name' => 'Totok Santoso', 'email' => 'fcs@fti-foxconn.com', 'section' => 'FCS Group', 'state' => 'Approver', 'level' => 7],
            ['username' => '002202', 'name' => 'Wahyu Purnomo', 'email' => 'wahyu.purnomo@fti-foxconn.com', 'section' => 'Engineering Section', 'state' => 'Originator', 'level' => 12],
            ['username' => '000415', 'name' => 'Wandoko', 'email' => 'wandoko@fti-foxconn.com', 'section' => 'Production Section', 'state' => 'Originator', 'level' => 10],
        ];

        foreach ($users as $u) {
            $existingRows = $this->db->table('users')
                ->where('username', $u['username'])
                ->get()
                ->getResultArray();

            if (! empty($existingRows)) {
                foreach ($existingRows as $row) {
                    $update = ['email' => $u['email']];
                    if (trim((string) ($row['name'] ?? '')) === '') {
                        $update['name'] = $u['name'];
                    }
                    if (trim((string) ($row['section'] ?? '')) === '') {
                        $update['section'] = $u['section'];
                    }
                    if (trim((string) ($row['state'] ?? '')) === '') {
                        $update['state'] = $u['state'];
                    }
                    if ((int) ($row['level'] ?? 0) === 0 && $u['level'] > 0) {
                        $update['level'] = $u['level'];
                    }
                    $this->db->table('users')->where('id', $row['id'])->update($update);
                }
            } else {
                $this->db->table('users')->insert([
                    'username' => $u['username'],
                    'name'     => $u['name'],
                    'email'    => $u['email'],
                    'password' => '',
                    'section'  => $u['section'],
                    'state'    => $u['state'],
                    'level'    => $u['level'],
                ]);
            }
        }
    }

    public function down()
    {
        // Sengaja dikosongkan agar rollback migrasi tidak menghapus data akun/email user produksi.
    }
}
