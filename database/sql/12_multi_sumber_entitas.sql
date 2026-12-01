-- =============================================================================
-- SIKEU - 12. Multi-sumber: ENTITAS dengan pembukuan TERPISAH (RS dari SIRUS, KLINIK dari SIKLIK)
-- Jalankan sebagai user SIKEU, SESUDAH 11_template_neraca_internal.sql.
-- Server baru: dijalankan otomatis oleh `php artisan migrate` (2026_12_01_100000_pasang_multi_sumber_entitas).
--
-- KONSEP
--   * Satu sumber data (config services.sumber.*) = satu ENTITAS. Tiap entitas punya buku sendiri: snapshot, peta akun,
--     tahun buku, periode (kunci/buka), jurnal (SIRUS/SIKLIK, MANUAL, SALDO_AWAL, PENUTUP), saldo akun, laporan.
--   * Bagan akun SIKEU (sikeumst_akuns) & template laporan DIPAKAI BERSAMA: akun tiap sumber dipetakan ke bagan yang sama.
--     Kode akun sumber boleh KEMBAR antar-sumber (legacy sama) -> peta akun berkunci (entitas, acc_id_sirus).
--   * Semua baris lama diisi entitas 'RS' -> data lama tetap jalan sebagai entitas RS tanpa perubahan.
--   * Pemisahan dijaga di DB oleh kunci gabungan: jurnal -> (entitas, periode), periode -> (entitas, tahun),
--     periode.snap_id_sah -> (snap_id, entitas) snapshot entitas yang SAMA, dan di kode oleh App\Support\Entitas.
--   * Nama tabel sikeumst_peta_akun_sirus DIPERTAHANKAN (dipakai generator 02/03); kini berisi peta semua sumber.
--   * Kolom entitas memakai DEFAULT 'RS' supaya kode lama (branch main) tetap bisa menulis selama masa peralihan.
--
-- Bagian: A periksa - B master entitas - C kolom entitas - D lepas kunci lama - E kunci baru - F verifikasi - G rollback
-- =============================================================================
SET DEFINE OFF

-- -----------------------------------------------------------------------------
-- A. PERIKSA - harus 0 baris (belum terpasang)
-- -----------------------------------------------------------------------------
SELECT table_name FROM user_tables WHERE table_name = 'SIKEUMST_ENTITAS';
SELECT table_name, column_name FROM user_tab_columns WHERE column_name = 'ENTITAS' AND table_name LIKE 'SIKEU%';

-- -----------------------------------------------------------------------------
-- B. MASTER ENTITAS - satu baris per sumber data (sumber_data = sikeutxn_jurnal_hdrs.sumber hasil posting)
-- -----------------------------------------------------------------------------
CREATE TABLE sikeumst_entitas (
  entitas          VARCHAR2(10)   NOT NULL,
  nama             VARCHAR2(100)  NOT NULL,
  sumber_data      VARCHAR2(10)   NOT NULL,
  urut             NUMBER(3)      DEFAULT 0 NOT NULL,
  aktif            VARCHAR2(1)    DEFAULT '1' NOT NULL,
  created_at       TIMESTAMP,
  CONSTRAINT pk_sikeumst_entitas PRIMARY KEY (entitas),
  CONSTRAINT uk_sikeu_entitas_sumber UNIQUE (sumber_data),
  CONSTRAINT ck_sikeu_entitas_aktif CHECK (aktif IN ('0','1'))
);
INSERT INTO sikeumst_entitas (entitas, nama, sumber_data, urut, created_at) VALUES ('RS', 'Rumah Sakit', 'SIRUS', 1, SYSTIMESTAMP);
INSERT INTO sikeumst_entitas (entitas, nama, sumber_data, urut, created_at) VALUES ('KLINIK', 'Klinik', 'SIKLIK', 2, SYSTIMESTAMP);
COMMIT;

-- -----------------------------------------------------------------------------
-- C. KOLOM ENTITAS - baris lama otomatis 'RS'
-- -----------------------------------------------------------------------------
ALTER TABLE sikeutxn_snap_hdrs       ADD (entitas VARCHAR2(10) DEFAULT 'RS' NOT NULL);
ALTER TABLE sikeumst_peta_akun_sirus ADD (entitas VARCHAR2(10) DEFAULT 'RS' NOT NULL);
ALTER TABLE sikeumst_tahun_bukus     ADD (entitas VARCHAR2(10) DEFAULT 'RS' NOT NULL);
ALTER TABLE sikeumst_periodes        ADD (entitas VARCHAR2(10) DEFAULT 'RS' NOT NULL);
ALTER TABLE sikeutxn_jurnal_hdrs     ADD (entitas VARCHAR2(10) DEFAULT 'RS' NOT NULL);
ALTER TABLE sikeutxn_saldo_akuns     ADD (entitas VARCHAR2(10) DEFAULT 'RS' NOT NULL);
ALTER TABLE sikeutxn_aset_susuts     ADD (entitas VARCHAR2(10) DEFAULT 'RS' NOT NULL);
ALTER TABLE sikeutxn_hpp_hdrs        ADD (entitas VARCHAR2(10) DEFAULT 'RS' NOT NULL);

-- -----------------------------------------------------------------------------
-- D. LEPAS KUNCI LAMA (tanpa entitas)
-- -----------------------------------------------------------------------------
ALTER TABLE sikeutxn_jurnal_hdrs     DROP CONSTRAINT fk_sikeu_jurnal_periode;
ALTER TABLE sikeutxn_saldo_akuns     DROP CONSTRAINT fk_sikeu_saldo_periode;
ALTER TABLE sikeutxn_aset_susuts     DROP CONSTRAINT fk_sikeu_susut_periode;
ALTER TABLE sikeutxn_hpp_hdrs        DROP CONSTRAINT fk_sikeu_hpp_periode;
ALTER TABLE sikeumst_periodes        DROP CONSTRAINT fk_sikeu_periode_tahun;
ALTER TABLE sikeumst_periodes        DROP CONSTRAINT fk_sikeu_periode_snap;
ALTER TABLE sikeumst_periodes        DROP CONSTRAINT pk_sikeumst_periodes;
ALTER TABLE sikeumst_tahun_bukus     DROP CONSTRAINT pk_sikeumst_tahun_bukus;
ALTER TABLE sikeutxn_saldo_akuns     DROP CONSTRAINT pk_sikeutxn_saldo_akuns;
ALTER TABLE sikeumst_peta_akun_sirus DROP CONSTRAINT pk_sikeumst_peta_akun_sirus;
ALTER TABLE sikeutxn_snap_hdrs       DROP CONSTRAINT uk_sikeutxn_snap_hdrs;
ALTER TABLE sikeutxn_jurnal_hdrs     DROP CONSTRAINT uk_sikeu_jurnal_no;
ALTER TABLE sikeutxn_hpp_hdrs        DROP CONSTRAINT uk_sikeu_hpp_periode;
ALTER TABLE sikeutxn_jurnal_hdrs     DROP CONSTRAINT ck_sikeu_jurnal_sumber;
DROP INDEX idx_sikeu_jurnal_periode;

-- -----------------------------------------------------------------------------
-- E. KUNCI BARU (berentitas)
-- -----------------------------------------------------------------------------
ALTER TABLE sikeumst_tahun_bukus     ADD CONSTRAINT pk_sikeumst_tahun_bukus PRIMARY KEY (entitas, tahun);
ALTER TABLE sikeumst_periodes        ADD CONSTRAINT pk_sikeumst_periodes PRIMARY KEY (entitas, periode);
ALTER TABLE sikeutxn_saldo_akuns     ADD CONSTRAINT pk_sikeutxn_saldo_akuns PRIMARY KEY (entitas, periode, akun_id);
ALTER TABLE sikeumst_peta_akun_sirus ADD CONSTRAINT pk_sikeumst_peta_akun_sirus PRIMARY KEY (entitas, acc_id_sirus);
ALTER TABLE sikeutxn_snap_hdrs       ADD CONSTRAINT uk_sikeutxn_snap_hdrs UNIQUE (entitas, periode, versi);
ALTER TABLE sikeutxn_snap_hdrs       ADD CONSTRAINT uk_sikeu_snap_entitas UNIQUE (snap_id, entitas);
ALTER TABLE sikeutxn_jurnal_hdrs     ADD CONSTRAINT uk_sikeu_jurnal_no UNIQUE (entitas, no_jurnal);
ALTER TABLE sikeutxn_hpp_hdrs        ADD CONSTRAINT uk_sikeu_hpp_periode UNIQUE (entitas, periode, lokasi);
ALTER TABLE sikeutxn_jurnal_hdrs     ADD CONSTRAINT ck_sikeu_jurnal_sumber
  CHECK (sumber IN ('SIRUS','SIKLIK','MANUAL','SUSUT','ASET','HPP','HUTANG','PIUTANG','SALDO_AWAL','PENUTUP'));

ALTER TABLE sikeutxn_snap_hdrs       ADD CONSTRAINT fk_sikeu_snap_entitas FOREIGN KEY (entitas) REFERENCES sikeumst_entitas (entitas);
ALTER TABLE sikeumst_peta_akun_sirus ADD CONSTRAINT fk_sikeu_peta_entitas FOREIGN KEY (entitas) REFERENCES sikeumst_entitas (entitas);
ALTER TABLE sikeumst_tahun_bukus     ADD CONSTRAINT fk_sikeu_thn_entitas  FOREIGN KEY (entitas) REFERENCES sikeumst_entitas (entitas);
ALTER TABLE sikeumst_periodes        ADD CONSTRAINT fk_sikeu_periode_tahun
  FOREIGN KEY (entitas, tahun) REFERENCES sikeumst_tahun_bukus (entitas, tahun);
-- versi sah periode WAJIB snapshot entitas yang sama
ALTER TABLE sikeumst_periodes        ADD CONSTRAINT fk_sikeu_periode_snap
  FOREIGN KEY (snap_id_sah, entitas) REFERENCES sikeutxn_snap_hdrs (snap_id, entitas);
ALTER TABLE sikeutxn_jurnal_hdrs     ADD CONSTRAINT fk_sikeu_jurnal_periode
  FOREIGN KEY (entitas, periode) REFERENCES sikeumst_periodes (entitas, periode);
ALTER TABLE sikeutxn_saldo_akuns     ADD CONSTRAINT fk_sikeu_saldo_periode
  FOREIGN KEY (entitas, periode) REFERENCES sikeumst_periodes (entitas, periode);
ALTER TABLE sikeutxn_aset_susuts     ADD CONSTRAINT fk_sikeu_susut_periode
  FOREIGN KEY (entitas, periode) REFERENCES sikeumst_periodes (entitas, periode);
ALTER TABLE sikeutxn_hpp_hdrs        ADD CONSTRAINT fk_sikeu_hpp_periode
  FOREIGN KEY (entitas, periode) REFERENCES sikeumst_periodes (entitas, periode);

CREATE INDEX idx_sikeu_snap_entitas    ON sikeutxn_snap_hdrs (entitas, periode, status);
-- penanda "sudah terpasang" untuk migrasi: indeks ini berkolom ENTITAS (dibuat paling akhir)
CREATE INDEX idx_sikeu_jurnal_periode  ON sikeutxn_jurnal_hdrs (entitas, periode, status);

-- -----------------------------------------------------------------------------
-- F. VERIFIKASI - 8 tabel berkolom ENTITAS; semua baris lama 'RS'; 2 entitas
-- -----------------------------------------------------------------------------
SELECT table_name FROM user_tab_columns WHERE column_name = 'ENTITAS' AND table_name LIKE 'SIKEU%' ORDER BY 1;
SELECT entitas, COUNT(*) FROM sikeutxn_jurnal_hdrs GROUP BY entitas;
SELECT entitas, COUNT(*) FROM sikeumst_peta_akun_sirus GROUP BY entitas;
SELECT entitas, nama, sumber_data FROM sikeumst_entitas ORDER BY urut;
SELECT constraint_name, status FROM user_constraints WHERE status <> 'ENABLED' AND table_name LIKE 'SIKEU%';

-- -----------------------------------------------------------------------------
-- G. ROLLBACK - hanya bila belum ada data entitas selain RS (hapus dulu baris KLINIK bila ada)
-- -----------------------------------------------------------------------------
-- DROP INDEX idx_sikeu_jurnal_periode; DROP INDEX idx_sikeu_snap_entitas;
-- ALTER TABLE sikeutxn_hpp_hdrs DROP CONSTRAINT fk_sikeu_hpp_periode;
-- ALTER TABLE sikeutxn_aset_susuts DROP CONSTRAINT fk_sikeu_susut_periode;
-- ALTER TABLE sikeutxn_saldo_akuns DROP CONSTRAINT fk_sikeu_saldo_periode;
-- ALTER TABLE sikeutxn_jurnal_hdrs DROP CONSTRAINT fk_sikeu_jurnal_periode;
-- ALTER TABLE sikeumst_periodes DROP CONSTRAINT fk_sikeu_periode_snap;
-- ALTER TABLE sikeumst_periodes DROP CONSTRAINT fk_sikeu_periode_tahun;
-- ALTER TABLE sikeumst_tahun_bukus DROP CONSTRAINT fk_sikeu_thn_entitas;
-- ALTER TABLE sikeumst_peta_akun_sirus DROP CONSTRAINT fk_sikeu_peta_entitas;
-- ALTER TABLE sikeutxn_snap_hdrs DROP CONSTRAINT fk_sikeu_snap_entitas;
-- ALTER TABLE sikeutxn_jurnal_hdrs DROP CONSTRAINT ck_sikeu_jurnal_sumber;
-- ALTER TABLE sikeutxn_hpp_hdrs DROP CONSTRAINT uk_sikeu_hpp_periode;
-- ALTER TABLE sikeutxn_jurnal_hdrs DROP CONSTRAINT uk_sikeu_jurnal_no;
-- ALTER TABLE sikeutxn_snap_hdrs DROP CONSTRAINT uk_sikeu_snap_entitas;
-- ALTER TABLE sikeutxn_snap_hdrs DROP CONSTRAINT uk_sikeutxn_snap_hdrs;
-- ALTER TABLE sikeumst_peta_akun_sirus DROP CONSTRAINT pk_sikeumst_peta_akun_sirus;
-- ALTER TABLE sikeutxn_saldo_akuns DROP CONSTRAINT pk_sikeutxn_saldo_akuns;
-- ALTER TABLE sikeumst_periodes DROP CONSTRAINT pk_sikeumst_periodes;
-- ALTER TABLE sikeumst_tahun_bukus DROP CONSTRAINT pk_sikeumst_tahun_bukus;
-- lalu pasang ulang kunci lama persis seperti di 01_struktur_pembukuan.sql (pk/uk/fk/ck/idx_sikeu_jurnal_periode),
-- ALTER TABLE ... DROP COLUMN entitas untuk 8 tabel di bagian C, dan DROP TABLE sikeumst_entitas.
