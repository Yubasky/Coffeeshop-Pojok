<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFotoDataToMenuTable extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
ALTER TABLE menu
    ADD COLUMN IF NOT EXISTS foto_mime VARCHAR(64) NULL,
    ADD COLUMN IF NOT EXISTS foto_data TEXT NULL;
SQL);

        $this->db->query(<<<'SQL'
COMMENT ON COLUMN menu.foto_mime IS
    'Tipe MIME gambar menu yang disimpan di database (image/jpeg, image/png, image/webp, image/gif).';
SQL);

        $this->db->query(<<<'SQL'
COMMENT ON COLUMN menu.foto_data IS
    'Konten biner gambar menu dalam format base64 sehingga foto tersimpan langsung di database tanpa bergantung pada penyimpanan lokal.';
SQL);
    }

    public function down()
    {
        $this->db->query(<<<'SQL'
ALTER TABLE menu
    DROP COLUMN IF EXISTS foto_data,
    DROP COLUMN IF EXISTS foto_mime;
SQL);
    }
}
