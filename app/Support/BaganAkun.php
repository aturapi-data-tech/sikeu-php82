<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Aturan bersama Bagan Akun (sikeumst_akuns) & Peta Akun sumber (sikeumst_peta_akun_sirus, berkunci (entitas, acc_id_sirus) —
 * satu tabel untuk semua sumber: SIRUS/RS, SIKLIK/KLINIK; kode akun sumber boleh kembar antar-entitas).
 *
 * Format kode (jumlah tingkat, digit, pemisah, nomor kontra) TIDAK di sini — dari pengaturan, lihat
 * App\Support\FormatKodeAkun. Tingkat 1 = kelompok (dibuat di Data Induk › Kelompok Akun). Di bawahnya akun dibuat
 * dari Bagan Akun di bawah header mana pun; tingkat terakhir selalu Detail, tingkat di atasnya boleh Header/Detail.
 * Hanya akun Detail yang boleh dijurnal.
 */
class BaganAkun
{
    private const CACHE_AKUN_SUMBER = 'sikeu.sumber-akun-list.';

    public const LABEL_ARUS_KAS = ['O' => 'Operasi', 'I' => 'Investasi', 'F' => 'Pendanaan'];

    public const LABEL_KONTROL_HP = ['H' => 'Hutang', 'P' => 'Piutang'];

    /** Tingkat akun baru = tingkat induk + 1; induk sah = Header yang belum di tingkat terakhir. */
    public static function tingkatAnak(object $induk): ?int
    {
        $tingkatAnak = (int) $induk->tingkat + 1;

        return $induk->tipe === 'H' && $tingkatAnak <= FormatKodeAkun::jumlahTingkat() ? $tingkatAnak : null;
    }

    /** Header aktif yang boleh menjadi induk akun baru (semua tingkat kecuali terakhir). */
    public static function indukList(): array
    {
        return DB::table('sikeumst_akuns')->where('tipe', 'H')->where('tingkat', '<', FormatKodeAkun::jumlahTingkat())
            ->where('aktif', '1')->orderBy('akun_id')->get(['akun_id', 'nama', 'tingkat'])->all();
    }

    /**
     * Akun detail aktif dikelompokkan per golongan — untuk pilihan tujuan peta akun.
     * @return array<string, array{nama: string, akun: array<string, string>}>
     */
    public static function detailPerGolongan(): array
    {
        $golonganList = [];
        $rows = DB::table('sikeumst_akuns as a')->join('sikeumst_akuns as g', 'g.akun_id', '=', 'a.induk_id')
            ->where('a.tipe', 'D')->where('a.aktif', '1')->orderBy('a.akun_id')
            ->get(['a.akun_id', 'a.nama', 'a.induk_id', 'g.nama as nama_induk']);
        foreach ($rows as $row) {
            $golonganList[$row->induk_id]['nama'] = $row->nama_induk;
            $golonganList[$row->induk_id]['akun'][$row->akun_id] = $row->nama;
        }

        return $golonganList;
    }

    /** Sudah pernah dijurnal / punya saldo? Akun seperti ini tak boleh diganti saldo normal / sifat kasnya, apalagi dihapus. */
    public static function sudahDipakai(string $akunId): bool
    {
        return DB::table('sikeutxn_jurnal_dtls')->where('akun_id', $akunId)->exists()
            || DB::table('sikeutxn_jurnal_dtls')->where('akun_lawan_id', $akunId)->exists()
            || DB::table('sikeutxn_saldo_akuns')->where('akun_id', $akunId)->exists();
    }

    /** Teks aman untuk kolom Oracle WE8ISO8859P1: ASCII cetak saja (simbol seperti — atau ≤ berubah jadi ¿). */
    public static function teksAman(string $teks): bool
    {
        return (bool) preg_match('/^[\x20-\x7E]*$/', $teks);
    }

    /**
     * Daftar akun SUMBER entitas (SIRUS untuk RS, SIKLIK untuk KLINIK) lewat API /akun, di-cache 10 menit PER ENTITAS
     * supaya buka-tutup layar tidak memanggil API terus.
     * @return array<string, array{acc_id: string, acc_name: string, acc_group: string, active_status: string, dk_status: string}>
     */
    public static function akunSumberList(string $entitas, bool $segarkan = false): array
    {
        $entitas = Entitas::wajib($entitas);
        if ($segarkan) {
            Cache::forget(self::CACHE_AKUN_SUMBER . $entitas);
        }

        return Cache::remember(self::CACHE_AKUN_SUMBER . $entitas, 600, function () use ($entitas) {
            $akunList = [];
            foreach (SumberApi::untukEntitas($entitas)->get('akun')['akun'] ?? [] as $akun) {
                $akunId = trim((string) ($akun['acc_id'] ?? ''));
                if ($akunId === '') {
                    continue;
                }
                $akunList[$akunId] = [
                    'acc_id' => $akunId,
                    'acc_name' => trim((string) ($akun['acc_name'] ?? '')),
                    'acc_group' => trim((string) ($akun['acc_group'] ?? '')),
                    'active_status' => trim((string) ($akun['active_status'] ?? '')),
                    'dk_status' => trim((string) ($akun['dk_status'] ?? '')),
                ];
            }

            return $akunList;
        });
    }

    /**
     * USULAN peta akun untuk entitas $entitas dari peta entitas lain ($dariEntitas, bawaan RS): akun sumber yang
     * kodenya SAMA dan namanya SAMA PERSIS (huruf besar/kecil & spasi ganda diabaikan) di kedua sumber. Hanya usulan —
     * tidak menulis apa pun; pemakai menerapkannya dari layar Peta Akun (tiap usulan dicatat ke audit). Kode sama tetapi
     * nama beda = TIDAK diusulkan (kode legacy bisa kembar dengan arti lain). Akun yang sudah dipetakan dilewati.
     * @param array<string, array{acc_id: string, acc_name: string}> $akunSumberList daftar akun sumber entitas tujuan
     * @return array<string, array{acc_id: string, acc_name: string, akun_id: string, nama_akun: string, dibukukan: string}>
     */
    public static function usulanPeta(string $entitas, array $akunSumberList, string $dariEntitas = Entitas::BAWAAN): array
    {
        $entitas = Entitas::wajib($entitas);
        $dariEntitas = Entitas::wajib($dariEntitas);
        if ($entitas === $dariEntitas) {
            return [];
        }
        $normal = fn (?string $teks) => mb_strtoupper(preg_replace('/\s+/', ' ', trim((string) $teks)));
        $sudahList = DB::table('sikeumst_peta_akun_sirus')->where('entitas', $entitas)->pluck('acc_id_sirus')->flip()->all();
        $acuanList = DB::table('sikeumst_peta_akun_sirus as p')->join('sikeumst_akuns as a', 'a.akun_id', '=', 'p.akun_id')
            ->where('p.entitas', $dariEntitas)->where('a.tipe', 'D')->where('a.aktif', '1')
            ->get(['p.acc_id_sirus', 'p.nama_sirus', 'p.akun_id', 'p.dibukukan', 'a.nama'])->keyBy('acc_id_sirus');

        $hasil = [];
        foreach ($akunSumberList as $accId => $akun) {
            $acuan = $acuanList[$accId] ?? null;
            if (isset($sudahList[$accId]) || !$acuan || $normal($acuan->nama_sirus) === '' || $normal($acuan->nama_sirus) !== $normal($akun['acc_name'] ?? '')) {
                continue;
            }
            $hasil[$accId] = ['acc_id' => (string) $accId, 'acc_name' => (string) ($akun['acc_name'] ?? ''), 'akun_id' => (string) $acuan->akun_id,
                'nama_akun' => (string) $acuan->nama, 'dibukukan' => (string) $acuan->dibukukan];
        }
        ksort($hasil);

        return $hasil;
    }

    /** Catat perubahan master ke sikeutxn_audit_logs. */
    public static function catatAudit(string $aksi, string $tabel, string $kunci, ?array $dataLama, ?array $dataBaru, ?string $keterangan = null): void
    {
        DB::table('sikeutxn_audit_logs')->insert([
            'user_id' => auth()->id(),
            'aksi' => $aksi,
            'tabel' => $tabel,
            'kunci' => $kunci,
            'data_lama' => $dataLama === null ? null : json_encode($dataLama, JSON_UNESCAPED_UNICODE),
            'data_baru' => $dataBaru === null ? null : json_encode($dataBaru, JSON_UNESCAPED_UNICODE),
            'keterangan' => $keterangan,
        ]);
    }
}
