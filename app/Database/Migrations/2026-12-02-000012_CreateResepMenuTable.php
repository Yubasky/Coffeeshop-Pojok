<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateResepMenuTable extends Migration
{
    public function up()
    {
        $this->db->query(<<<'SQL'
CREATE TABLE resep_menu (
    resep_menu_id     BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    menu_id           BIGINT         NOT NULL,
    bahan_baku_id     BIGINT         NOT NULL,
    jumlah_dibutuhkan NUMERIC(12, 2) NOT NULL,
    waktu_dibuat      TIMESTAMPTZ    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    waktu_diperbarui  TIMESTAMPTZ    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_resep_menu_menu
        FOREIGN KEY (menu_id)
        REFERENCES menu (menu_id)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,
    CONSTRAINT fk_resep_menu_bahan_baku
        FOREIGN KEY (bahan_baku_id)
        REFERENCES bahan_baku (bahan_baku_id)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,
    CONSTRAINT uq_resep_menu_kombinasi
        UNIQUE (menu_id, bahan_baku_id),
    CONSTRAINT chk_resep_menu_jumlah_positif
        CHECK (jumlah_dibutuhkan > 0)
);
SQL);

        $this->db->query(<<<'SQL'
CREATE INDEX idx_resep_menu_menu_id
    ON resep_menu (menu_id);
SQL);

        $this->db->query(<<<'SQL'
CREATE INDEX idx_resep_menu_bahan_baku_id
    ON resep_menu (bahan_baku_id);
SQL);

        $this->db->query(<<<'SQL'
COMMENT ON TABLE resep_menu IS
    'Komposisi bahan baku dan takaran per porsi untuk setiap menu (acuan pemotongan stok otomatis saat pembayaran lunas dan pengembalian stok saat pembatalan).';
SQL);
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS resep_menu CASCADE;');
    }
}
