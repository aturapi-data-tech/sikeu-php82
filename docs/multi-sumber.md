# Multi-sumber & entitas (buku terpisah)

SIKEU membaca jurnal dari lebih dari satu aplikasi pelayanan. **Satu sumber = satu entitas = satu buku**:

| Sumber (config) | Entitas | Sumber jurnal (`sikeutxn_jurnal_hdrs.sumber`) | Awalan no. jurnal |
|-----------------|---------|-----------------------------------------------|-------------------|
| `sirus`  (rumah sakit) | `RS`     | `SIRUS`  | `SR-` |
| `siklik` (klinik)      | `KLINIK` | `SIKLIK` | `SK-` |

Belum ada laporan konsolidasi (sengaja; bisa ditambah kemudian di atas `LaporanKeuangan` dengan menjumlah per entitas).

## Apa yang per entitas, apa yang bersama

- **Per entitas** (kolom `ENTITAS`, DDL `database/sql/12_multi_sumber_entitas.sql`): `sikeutxn_snap_hdrs` (versi bernomor per
  entitas+periode), `sikeumst_peta_akun_sirus` (PK `entitas, acc_id_sirus`), `sikeumst_tahun_bukus`, `sikeumst_periodes`
  (PK `entitas, periode`), `sikeutxn_jurnal_hdrs` (no_jurnal unik per entitas), `sikeutxn_saldo_akuns`, `sikeutxn_aset_susuts`,
  `sikeutxn_hpp_hdrs`. Pengaturan per entitas memakai kunci `kunci@ENTITAS` (RS tetap kunci lama): `pembukuan.tahun_mulai`,
  `akun.laba_ditahan`, `akun.laba_berjalan` (akun laba mewarisi RS bila belum diatur).
- **Bersama**: bagan akun (`sikeumst_akuns`, kelompok, format kode), template laporan, pengguna & hak akses.
- Data lama = entitas `RS` (DDL 12 mengisi semua baris lama). Kolom `entitas` ber-DEFAULT `'RS'` selama peralihan.

## Bagaimana pemisahan dijaga

1. **Database**: kunci gabungan — jurnal → `(entitas, periode)` periode; periode → `(entitas, tahun)` tahun buku;
   `periode.snap_id_sah` → `(snap_id, entitas)` snapshot, jadi versi sah sebuah periode Klinik **tidak mungkin** snapshot RS.
2. **Kelas pembukuan berentitas**: `new BukuBesar($entitas)`, `new SaldoAwal($entitas)`, `new JurnalUmum($entitas)`,
   `LaporanKeuangan::labaRugi($entitas, …)` / `neraca($entitas, …)`, `SnapshotJurnal::mulai($entitas, …)`. Semua query
   tabel berentitas menyaring `entitas`; `BukuBesar::snapshotMilik()` menolak snapshot entitas lain.
3. **API**: `SumberApi::untukEntitas($entitas)` — URL, akun & cache token per sumber. `/cabang` diperiksa: SIKLIK wajib
   menjawab `sumber_sistem: "siklik"`; jawaban tanpa field itu dianggap SIRUS → bila URL SIKLIK keliru menunjuk SIRUS, ditolak.
4. **Layar**: `<x-pilih-entitas :entitas="$entitas" />` di bawah judul; pilihan disimpan di sesi (`Entitas::aktif()`),
   halaman menyalinnya ke properti `#[Locked] public string $entitas` saat mount (tab lain yang ganti entitas tidak
   membelokkan aksi halaman yang sudah terbuka). Anak komponen menerima `:entitas="$entitas"`.

Aturan menulis kode baru: **jangan pernah** `DB::table('sikeumst_periodes'|'sikeumst_tahun_bukus'|'sikeutxn_jurnal_hdrs'|
'sikeutxn_snap_hdrs'|'sikeumst_peta_akun_sirus'|'sikeutxn_saldo_akuns')` tanpa `->where('entitas', …)`, dan sisipan ke
tabel itu wajib mengisi `entitas` (jangan andalkan DEFAULT).

## Peta akun sumber baru

Peta Klinik dimulai **kosong** (tidak ada seed). Di Data Induk › Peta Akun (entitas Klinik):
- kode akun SIKLIK boleh sama dengan SIRUS (legacy sama) — petanya terpisah;
- tombol **Usulan dari Peta RS** (`BaganAkun::usulanPeta`) mengusulkan akun yang **kode dan nama sama persis** dengan peta RS
  (kode sama, nama beda → tidak diusulkan). Menerapkan usulan hanya menulis peta (diaudit `TAMBAH_USULAN`), tidak memosting;
- posting tetap ditolak selama ada akun di snapshot yang belum dipetakan.

## Awalan label (keterangan baris jurnal)

`config('services.sumber.<kode>.awalan_label')` — daftar awalan nama transaksi yang dikenali (mis. SIKLIK:
`RJ JD TRANSAKSI`, `BAYAR RJ`, `SLS`, `RCV`, `CASH IN`, `CASH OUT`); yang terpanjang dicocokkan dulu. Kosong = gaya SIRUS
(teks sebelum `(`, mis. `BAYAR_RJ (`). Dipakai `Entitas::sqlAwalanLabel()` → keterangan baris jurnal "BAYAR RJ (12 trx)".
Label cabang (`BukuBesar::labelCabangBaca`) menerima ekspresi SQL SIRUS maupun teks biasa.

## Menambah sumber / entitas baru

1. **Config** `config/services.php` → `sumber.<kode>`: `entitas`, `nama`, `label`, `url`, `user`, `password`, `path`,
   `awalan_no` (unik), `awalan_label`; tambahkan env-nya di `.env.example`.
2. **DDL bernomor berikutnya** (`database/sql/NN_…sql`, lengkap periksa/verifikasi/rollback) + migrasi kecil berpenanda
   (pola `2026_12_01_100000_pasang_multi_sumber_entitas`):
   - `INSERT INTO sikeumst_entitas (entitas, nama, sumber_data, urut, created_at) VALUES ('<ENTITAS>', '<nama>', '<KODE BESAR>', n, SYSTIMESTAMP);`
   - ganti `ck_sikeu_jurnal_sumber` supaya memuat `'<KODE BESAR>'` (DROP lalu ADD CONSTRAINT dengan daftar lengkap).
3. **Server sumber** menyediakan kontrak API yang sama (`/token`, `/akun`, `/cabang` + `sumber_sistem:"<kode>"`,
   `/jurnal/{YYYY}/{MM}?cabang=N`, `/saldo-awal/{YYYY}`) dan akun API untuk SIKEU.
4. Uji: Sistem › Sambungan Sumber Data; lalu pilih entitas baru → Pengaturan Pembukuan (tahun pertama, buka tahun) →
   Peta Akun → Tarik Data → Sahkan.
5. Uji otomatis: `php artisan test tests/Feature/SumberApiTest.php` (tanpa DB) dan
   `SIKEU_UJI_ORACLE=1 php artisan test tests/Feature/MultiSumberOracleTest.php` (Oracle lokal, dalam transaksi yang di-rollback).

## Peta per label cabang (pengecualian)

Peta akun biasa = satu akun sumber → satu akun SIKEU. Bila satu akun sumber menampung banyak jenis transaksi
(SIKLIK **4101 PENJUALAN** = obat + jasa dokter + jasa medis + lab + admin), pecah menurut **awalan label** baris
snapshot (`txn_name`) di **Data Induk › Peta Akun › Peta per Label Cabang** (tabel `sikeumst_peta_akun_cabangs`,
`database/sql/14_peta_akun_cabang.sql`, kelas `App\Support\PetaAkunCabang`).

- Berlaku di posting, isi keterangan, dan rincian jurnal (satu ekspresi bersama: `NVL(pengecualian, peta biasa)`),
  untuk sisi akun maupun sisi lawan.
- Pola yang saling awalan untuk akun yang sama ditolak (satu baris tak boleh cocok dua pola). Tanpa `%`/`_`.
- Status "masuk pembukuan" tetap dari peta biasa. Perubahan berlaku untuk posting berikutnya — sahkan ulang periode lama.
- Seed Klinik: `database/sql/15_peta_akun_cabang_klinik.sql` (4101: RJ OBAT/JD/JM/JK/LAB/RAD/RJ ADMIN/RS ADMIN, SLS).
