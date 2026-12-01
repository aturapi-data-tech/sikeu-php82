-- =============================================================================
-- SIKEU - 14. Peta akun PER LABEL CABANG (pengecualian di atas peta akun biasa)
-- Jalankan sebagai user SIKEU, SESUDAH 12_multi_sumber_entitas.sql.
-- Server baru: dijalankan otomatis oleh `php artisan migrate` (2026_12_01_110000_pasang_peta_akun_cabang).
--
-- KENAPA
--   Peta akun biasa memetakan SATU akun sumber ke SATU akun SIKEU. Di SIKLIK akun 4101 PENJUALAN menampung SEMUA
--   pendapatan RJ (obat, jasa dokter, jasa medis, lab, admin) — tiap jenis datang sebagai CABANG sendiri
--   (label "RJ OBAT TRANSAKSI", "RJ JD TRANSAKSI", ...). Tabel ini memetakan (akun sumber + awalan label) ke akun
--   SIKEU lain, sehingga Laba Rugi bisa memisahkan pendapatan obat dari jasa.
--
-- ATURAN
--   * Baris snapshot dengan txn_acc = acc_id_sirus DAN txn_name berawalan pola_label → akun_id tabel ini; selain itu
--     → peta biasa (sikeumst_peta_akun_sirus). Berlaku juga untuk sisi lawan (txn_acc_k) supaya akun_lawan ikut benar.
--   * Satu baris snapshot TIDAK BOLEH cocok dengan dua pola untuk akun yang sama → pola yang saling awalan ("RJ" vs
--     "RJ OBAT") ditolak aplikasi (App\Support\PetaAkunCabang::simpan). pola_label tanpa % dan _ (dipakai di LIKE).
--   * Akun sumber wajib sudah ada di peta biasa entitas itu (FK) — status "dibukukan" tetap dari peta biasa.
--   * Mengubah tabel ini tidak mengubah jurnal yang sudah diposting: sahkan ulang snapshot periodenya.
-- =============================================================================
SET DEFINE OFF

CREATE TABLE sikeumst_peta_akun_cabangs (
  entitas          VARCHAR2(10)   NOT NULL,
  acc_id_sirus     VARCHAR2(30)   NOT NULL,
  pola_label       VARCHAR2(100)  NOT NULL,
  akun_id          VARCHAR2(30)   NOT NULL,
  keterangan       VARCHAR2(200),
  dibuat_oleh      NUMBER(19),
  created_at       TIMESTAMP,
  updated_at       TIMESTAMP,
  CONSTRAINT pk_sikeumst_peta_akun_cabangs PRIMARY KEY (entitas, acc_id_sirus, pola_label),
  CONSTRAINT fk_sikeu_petacab_peta FOREIGN KEY (entitas, acc_id_sirus) REFERENCES sikeumst_peta_akun_sirus (entitas, acc_id_sirus),
  CONSTRAINT fk_sikeu_petacab_akun FOREIGN KEY (akun_id) REFERENCES sikeumst_akuns (akun_id),
  CONSTRAINT ck_sikeu_petacab_pola CHECK (INSTR(pola_label, '%') = 0 AND INSTR(pola_label, '_') = 0)
);
CREATE INDEX idx_sikeu_petacab_akun ON sikeumst_peta_akun_cabangs (akun_id);

-- VERIFIKASI
SELECT table_name FROM user_tables WHERE table_name = 'SIKEUMST_PETA_AKUN_CABANGS';

-- ROLLBACK (manual, DBA): DROP TABLE sikeumst_peta_akun_cabangs;
