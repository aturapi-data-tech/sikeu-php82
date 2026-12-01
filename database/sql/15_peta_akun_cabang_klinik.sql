-- =============================================================================
-- SIKEU - 15. Peta per label cabang awal entitas KLINIK: memecah SIKLIK 4101 PENJUALAN per jenis pendapatan.
-- Jalankan SESUDAH 13_peta_akun_klinik.sql & 14_peta_akun_cabang.sql. Idempoten (lewati yang sudah ada).
-- Label cabang SIKLIK (JurnalCabang): RJ OBAT/JD/JM/JK/LAB/RAD/RJ ADMIN/RS ADMIN/LAIN TRANSAKSI, SLS (penjualan apotek).
-- RJ LAIN tidak dipecah (tetap peta biasa 4101 → 4.1.02.008 Pelayanan Lain-lain Klinik).
-- =============================================================================
SET DEFINE OFF
INSERT INTO sikeumst_peta_akun_cabangs (entitas, acc_id_sirus, pola_label, akun_id, keterangan, created_at)
SELECT 'KLINIK', '4101', x.pola, x.akun, x.ket, SYSDATE FROM (
  SELECT 'RJ OBAT' pola, '4.2.01.002' akun, 'Obat resep RJ klinik' ket FROM dual UNION ALL
  SELECT 'RJ JD', '4.1.02.003', 'Jasa dokter' FROM dual UNION ALL
  SELECT 'RJ JM', '4.1.02.004', 'Jasa medis / tindakan' FROM dual UNION ALL
  SELECT 'RJ JK', '4.1.02.005', 'Jasa karyawan (paramedis)' FROM dual UNION ALL
  SELECT 'RJ LAB', '4.1.02.006', 'Laboratorium' FROM dual UNION ALL
  SELECT 'RJ RAD', '4.1.02.007', 'Radiologi' FROM dual UNION ALL
  SELECT 'RJ RJ ADMIN', '4.1.02.001', 'Administrasi RJ' FROM dual UNION ALL
  SELECT 'RJ RS ADMIN', '4.1.02.001', 'Administrasi' FROM dual UNION ALL
  SELECT 'SLS', '4.2.01.005', 'Penjualan apotek (bebas/resep luar)' FROM dual
) x
WHERE EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus p WHERE p.entitas = 'KLINIK' AND p.acc_id_sirus = '4101')
  AND NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_cabangs c WHERE c.entitas = 'KLINIK' AND c.acc_id_sirus = '4101' AND c.pola_label = x.pola);
COMMIT;
