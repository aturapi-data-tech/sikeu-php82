<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * PETA AKUN PER LABEL CABANG — pengecualian di atas peta akun biasa (sikeumst_peta_akun_cabangs, database/sql/14).
 *
 * Satu akun sumber yang menampung banyak jenis transaksi (SIKLIK 4101 PENJUALAN = obat + jasa dokter + jasa medis +
 * lab + admin) dipecah menurut AWALAN LABEL baris snapshot (txn_name): "RJ OBAT…" → Penjualan Obat Klinik, dst.
 * Baris yang tak cocok pola mana pun tetap memakai peta biasa.
 *
 * Dipakai BukuBesar (posting, isi keterangan, rincian) lewat sqlJoin() + sqlAkun()/sqlAkunLawan() — satu sumber
 * ekspresi supaya ketiganya selalu sepakat. LEFT JOIN + NVL (bukan subquery skalar): Oracle tak membolehkan subquery
 * di GROUP BY, dan tanpa UNION (wrong result 10.2.0.1). Syaratnya satu baris cocok PALING BANYAK satu pola per akun —
 * dijaga simpan(): pola yang saling awalan ditolak.
 */
class PetaAkunCabang
{
    /** Huruf, angka, spasi & tanda baca label cabang yang wajar; tanpa % dan _ (karakter khusus LIKE). */
    private const POLA_SAH = '/^[A-Z0-9][A-Z0-9 .\/()&\-]{0,99}$/';

    /** LEFT JOIN pengecualian untuk sisi akun (ca) & sisi lawan (cl). Alias wajib: d = snap_dtls, pa = peta biasa akun. */
    public static function sqlJoin(): string
    {
        return " LEFT JOIN sikeumst_peta_akun_cabangs ca ON ca.entitas = pa.entitas AND ca.acc_id_sirus = d.txn_acc AND d.txn_name LIKE ca.pola_label || '%'"
            . " LEFT JOIN sikeumst_peta_akun_cabangs cl ON cl.entitas = pa.entitas AND cl.acc_id_sirus = d.txn_acc_k AND d.txn_name LIKE cl.pola_label || '%' ";
    }

    public static function sqlAkun(): string
    {
        return 'NVL(ca.akun_id, pa.akun_id)';
    }

    public static function sqlAkunLawan(): string
    {
        return 'NVL(cl.akun_id, pl.akun_id)';
    }

    /** @return array<int, object> pengecualian entitas, urut akun & pola */
    public static function daftar(string $entitas): array
    {
        return DB::table('sikeumst_peta_akun_cabangs as c')->leftJoin('sikeumst_akuns as a', 'a.akun_id', '=', 'c.akun_id')
            ->where('c.entitas', Entitas::wajib($entitas))->orderBy('c.acc_id_sirus')->orderBy('c.pola_label')
            ->get(['c.acc_id_sirus', 'c.pola_label', 'c.akun_id', 'a.nama as nama_akun', 'c.keterangan'])->all();
    }

    public static function normalPola(string $pola): string
    {
        return mb_strtoupper(preg_replace('/\s+/', ' ', trim($pola)));
    }

    /** Tambah / ubah satu pengecualian. Pola yang saling awalan dengan pola lain akun yang sama ditolak. */
    public static function simpan(string $entitas, string $accId, string $pola, string $akunId, ?string $keterangan, ?int $userId): void
    {
        $entitas = Entitas::wajib($entitas);
        $accId = trim($accId);
        $pola = self::normalPola($pola);
        $akunId = trim($akunId);
        if (!preg_match(self::POLA_SAH, $pola)) {
            throw new RuntimeException('Pola label: huruf besar/angka/spasi, maks 100 huruf, tanpa % dan _ (contoh "RJ OBAT").');
        }
        if (!DB::table('sikeumst_peta_akun_sirus')->where('entitas', $entitas)->where('acc_id_sirus', $accId)->exists()) {
            throw new RuntimeException("Akun sumber {$accId} belum ada di Peta Akun entitas {$entitas} — petakan akunnya dulu.");
        }
        $akun = DB::table('sikeumst_akuns')->where('akun_id', $akunId)->first(['tipe', 'aktif']);
        if (!$akun || $akun->tipe !== 'D' || $akun->aktif !== '1') {
            throw new RuntimeException("Akun SIKEU {$akunId} harus akun Detail yang aktif.");
        }
        foreach (DB::table('sikeumst_peta_akun_cabangs')->where('entitas', $entitas)->where('acc_id_sirus', $accId)->where('pola_label', '<>', $pola)->pluck('pola_label') as $lain) {
            if (str_starts_with($pola, $lain) || str_starts_with($lain, $pola)) {
                throw new RuntimeException("Pola \"{$pola}\" bertumpang dengan pola \"{$lain}\" di akun {$accId} — satu baris tak boleh cocok dua pola. Pakai pola yang tidak saling awalan.");
            }
        }
        if ($keterangan !== null && trim($keterangan) !== '' && !BaganAkun::teksAman($keterangan)) {
            throw new RuntimeException('Keterangan: hanya huruf, angka & tanda baca biasa.');
        }

        DB::transaction(function () use ($entitas, $accId, $pola, $akunId, $keterangan, $userId) {
            $lama = DB::table('sikeumst_peta_akun_cabangs')->where('entitas', $entitas)->where('acc_id_sirus', $accId)->where('pola_label', $pola)->first();
            $isi = ['akun_id' => $akunId, 'keterangan' => trim((string) $keterangan) !== '' ? mb_substr(trim((string) $keterangan), 0, 200) : null];
            if ($lama) {
                DB::table('sikeumst_peta_akun_cabangs')->where('entitas', $entitas)->where('acc_id_sirus', $accId)->where('pola_label', $pola)
                    ->update($isi + ['updated_at' => now()]);
            } else {
                DB::table('sikeumst_peta_akun_cabangs')->insert($isi + ['entitas' => $entitas, 'acc_id_sirus' => $accId, 'pola_label' => $pola,
                    'dibuat_oleh' => $userId, 'created_at' => now()]);
            }
            BaganAkun::catatAudit($lama ? 'UBAH' : 'TAMBAH', 'SIKEUMST_PETA_AKUN_CABANGS', Entitas::kunciAudit($entitas, "{$accId}|{$pola}"),
                $lama ? ['akun_id' => $lama->akun_id] : null, $isi);
        });
    }

    public static function hapus(string $entitas, string $accId, string $pola): void
    {
        $entitas = Entitas::wajib($entitas);
        DB::transaction(function () use ($entitas, $accId, $pola) {
            $lama = DB::table('sikeumst_peta_akun_cabangs')->where('entitas', $entitas)->where('acc_id_sirus', $accId)->where('pola_label', $pola)->first();
            if (!$lama) {
                return;
            }
            DB::table('sikeumst_peta_akun_cabangs')->where('entitas', $entitas)->where('acc_id_sirus', $accId)->where('pola_label', $pola)->delete();
            BaganAkun::catatAudit('HAPUS', 'SIKEUMST_PETA_AKUN_CABANGS', Entitas::kunciAudit($entitas, "{$accId}|{$pola}"), ['akun_id' => $lama->akun_id], null);
        });
    }

    /**
     * Pratinjau dampak pada satu snapshot: per pola → jumlah baris & nilai yang dialihkan. Pola tanpa baris = mungkin salah
     * ketik / label sumber berubah.
     * @return array<int, array{acc: string, pola: string, akun_id: string, baris: int, debit: float, kredit: float}>
     */
    public static function dampak(string $entitas, int $snapId): array
    {
        $rows = DB::select(
            "SELECT c.acc_id_sirus AS acc, c.pola_label AS pola, c.akun_id, COUNT(d.txn_acc) AS baris,
                    NVL(SUM(d.txn_d), 0) AS debit, NVL(SUM(d.txn_k), 0) AS kredit
               FROM sikeumst_peta_akun_cabangs c
               LEFT JOIN sikeutxn_snap_dtls d ON d.snap_id = ? AND d.txn_acc = c.acc_id_sirus AND d.txn_name LIKE c.pola_label || '%'
                    AND (d.txn_d <> 0 OR d.txn_k <> 0)
              WHERE c.entitas = ?
              GROUP BY c.acc_id_sirus, c.pola_label, c.akun_id
              ORDER BY c.acc_id_sirus, c.pola_label",
            [$snapId, Entitas::wajib($entitas)]
        );

        return array_map(fn ($r) => ['acc' => (string) $r->acc, 'pola' => (string) $r->pola, 'akun_id' => (string) $r->akun_id,
            'baris' => (int) $r->baris, 'debit' => (float) $r->debit, 'kredit' => (float) $r->kredit], $rows);
    }
}
