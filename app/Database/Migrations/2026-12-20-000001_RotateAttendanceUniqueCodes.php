<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RotateAttendanceUniqueCodes extends Migration
{
    public function up()
    {
        $tables = ['tb_guru', 'tb_siswa'];

        foreach ($tables as $table) {
            if (!$this->db->tableExists($table)) {
                continue;
            }

            $key = $table === 'tb_guru' ? 'id_guru' : 'id_siswa';

            $rows = $this->db->table($table)->select($key)->get();

            foreach ($rows->getResultArray() as $row) {
                do {
                    $token = bin2hex(random_bytes(16));
                    $exists = $this->db->table($table)
                        ->where('unique_code', $token)
                        ->countAllResults() > 0;
                } while ($exists);

                $this->db->table($table)
                    ->where($key, $row[$key])
                    ->update(['unique_code' => $token]);
            }
        }
    }

    public function down()
    {
        //
    }
}
