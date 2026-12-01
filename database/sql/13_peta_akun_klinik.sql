-- Peta akun awal entitas KLINIK (siklik) → bagan akun standar SIKEU. Dibuat 1 Des 2026 dari peta yang
-- diterapkan & diaudit di DB dev. Kode akun siklik (1111, 4101, ...) TIDAK sama dengan sirus, jadi usulan
-- otomatis dari peta RS kosong; peta ini disusun manual per makna akun. Idempoten (lewati yang sudah ada).
-- CATATAN: siklik 4101 PENJUALAN menampung SEMUA pendapatan RJ (obat, jasa, lab, admin) → satu akun SIKEU;
-- rincian per jenis pendapatan belum bisa dipisah di SIKEU. 5101 HPP tidak dibukukan (modul HPP SIKEU), sama dgn RS.
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '1111', 'KAS BESAR', '1.1.01.006', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '1111');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '1112', 'KAS KLINIK', '1.1.01.003', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '1112');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '1113', 'KAS APOTEK', '1.1.01.002', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '1113');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '1114', 'KAS LAB', '1.1.01.003', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '1114');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '1115', 'KAS GIGI', '1.1.01.003', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '1115');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '1121', 'DEPOSITO DI BPR', '1.1.01.201', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '1121');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '1131', 'PIUTANG DAGANG', '1.1.02.002', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '1131');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '1132', 'CADANGAN KERUGIAN PIUTANG', '1.1.02.901', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '1132');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '1133', 'PIUTANG KARYAWAN', '1.1.03.001', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '1133');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '1134', 'PIUTANG LAIN-LAIN', '1.1.03.002', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '1134');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '1141', 'PERSEDIAAN BARANG', '1.1.04.003', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '1141');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '1151', 'PERSEKOT BIAYA PERJALANAN', '1.1.05.005', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '1151');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '1152', 'PERSEKOT BIAYA ASURANSI', '1.1.05.004', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '1152');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '1201', 'INVESTASI JANGKA PANJANG', '1.2.04.002', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '1201');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '1311', 'TANAH', '1.2.01.001', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '1311');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '1312', 'PERALATAN TOKO', '1.2.01.005', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '1312');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '1313', 'KENDARAAN', '1.2.01.006', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '1313');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '1322', 'AKUMULASI PENYUSUTAN PERALATAN TOKO', '1.2.02.005', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '1322');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '1323', 'AKUMULASI PENYUSUTAN KENDARAAN', '1.2.02.006', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '1323');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '2101', 'UTANG DAGANG', '2.1.01.001', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '2101');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '2102', 'UTANG GAJI', '2.1.04.001', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '2102');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '2103', 'UTANG JANGKA PENDEK BANK', '2.1.06.001', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '2103');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '2104', 'UTANG JANGKA PENDEK LAIN-LAIN', '2.1.07.002', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '2104');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '2201', 'UTANG JANGKA PANJANG DARI BANK', '2.2.01.001', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '2201');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '3001', 'MODAL PEMILIK', '3.1.01.001', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '3001');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '3002', 'LABA PERIODE BERJALAN', '3.1.02.002', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '3002');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '3004', 'AKUMULASI LABA', '3.1.02.001', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '3004');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '4101', 'PENJUALAN', '4.1.02.008', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '4101');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '4102', 'PENDAPATAN DISKON SUPPLIER', '5.1.01.901', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '4102');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '5101', 'HARGA POKOK PENJUALAN', '5.1.01.003', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '5101');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '5102', 'BEBAN DISKON PENJUALAN', '4.3.02.004', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '5102');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '5211', 'BIAYA GAJI', '6.1.01.002', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '5211');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '5212', 'BIAYA PEMASARAN', '6.2.01.017', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '5212');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '5213', 'BIAYA PENYUSUTAN PERALATAN TOKO', '6.3.01.005', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '5213');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '5214', 'BIAYA PENGIRIMAN', '6.2.01.006', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '5214');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '5215', 'BIAYA PENJUALAN RUPA-RUPA', '6.2.01.008', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '5215');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '5216', 'BIAYA SEWA', '6.2.01.016', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '5216');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '5217', 'BIAYA PENYUSUTAN KENDARAAN', '6.3.01.006', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '5217');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '5218', 'BIAYA PERJALANAN', '6.2.01.013', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '5218');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '5219', 'BIAYA ASURANSI', '6.2.01.015', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '5219');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '5220', 'BIAYA PERLENGKAPAN KANTOR', '6.2.01.002', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '5220');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '5221', 'BIAYA ADMINISTRASI RUPA-RUPA', '6.2.01.009', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '5221');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '5222', 'BIAYA OPERASIONAL MEDIS', '5.4.03.001', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '5222');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '5223', 'BIAYA OPERASIONAL NON MEDIS', '6.2.01.008', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '5223');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '5224', 'BIAYA KONSUMSI', '6.2.01.014', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '5224');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '5225', 'BIAYA PPN PEMBELIAN', '5.1.01.004', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '5225');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '5226', 'BIAYA MATERAI PEMBELIAN', '6.2.01.010', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '5226');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '6101', 'PENDAPATAN LAIN-LAIN', '7.1.01.004', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '6101');
INSERT INTO sikeumst_peta_akun_sirus (entitas, acc_id_sirus, nama_sirus, akun_id, dibukukan, created_at)
SELECT 'KLINIK', '6102', 'BIAYA LAIN-LAIN', '8.1.01.004', '1', SYSDATE FROM dual
 WHERE NOT EXISTS (SELECT 1 FROM sikeumst_peta_akun_sirus WHERE entitas = 'KLINIK' AND acc_id_sirus = '6102');
COMMIT;
