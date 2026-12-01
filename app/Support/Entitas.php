<?php

namespace App\Support;

use RuntimeException;

/**
 * ENTITAS PEMBUKUAN — SIKEU memegang BUKU TERPISAH per entitas (RS dari SIRUS, KLINIK dari SIKLIK). Satu sumber data
 * (config services.sumber.*) = satu entitas. Setiap baris snapshot, peta akun, tahun buku, periode, jurnal, dan saldo
 * membawa kolom ENTITAS (DDL 12_multi_sumber_entitas.sql) dan setiap query pembukuan WAJIB menyaringnya.
 *
 * Bagan akun SIKEU (sikeumst_akuns) & template laporan DIPAKAI BERSAMA — akun tiap sumber dipetakan ke bagan yang sama
 * lewat peta akun per entitas. Laporan konsolidasi belum ada (sengaja).
 *
 * Entitas yang sedang dipilih disimpan di sesi (aktif()); halaman Livewire menyalinnya ke properti #[Locked] saat mount
 * supaya ganti entitas di tab lain tidak membelokkan aksi di halaman yang sudah terbuka.
 */
class Entitas
{
    /** Entitas data lama (sebelum multi-sumber) — semua baris lama diisi ini oleh DDL 12. */
    public const BAWAAN = 'RS';

    private const KUNCI_SESI = 'sikeu.entitas';

    /**
     * @return array<string, array{kode: string, sumber: string, nama: string, label: string, sumber_jurnal: string, awalan_no: string, awalan_label: array<int, string>}>
     */
    public static function daftar(): array
    {
        $hasil = [];
        foreach ((array) config('services.sumber', []) as $sumber => $isi) {
            $kode = strtoupper((string) ($isi['entitas'] ?? ''));
            if ($kode === '') {
                continue;
            }
            $hasil[$kode] = [
                'kode' => $kode,
                'sumber' => (string) $sumber,
                'nama' => (string) ($isi['nama'] ?? $kode),
                'label' => (string) ($isi['label'] ?? strtoupper((string) $sumber)),
                'sumber_jurnal' => strtoupper((string) $sumber),
                'awalan_no' => (string) ($isi['awalan_no'] ?? strtoupper(substr((string) $sumber, 0, 2))),
                'awalan_label' => array_values(array_filter(array_map('strval', (array) ($isi['awalan_label'] ?? [])))),
            ];
        }

        return $hasil;
    }

    public static function ada(?string $kode): bool
    {
        return $kode !== null && isset(self::daftar()[$kode]);
    }

    /** Kode entitas sah atau galat — dipakai semua kelas pembukuan di konstruktornya. */
    public static function wajib(?string $kode): string
    {
        $kode = strtoupper(trim((string) $kode));
        if (!self::ada($kode)) {
            throw new RuntimeException("Entitas '{$kode}' tidak dikenal (lihat config services.sumber).");
        }

        return $kode;
    }

    /** Entitas yang sedang dipilih pemakai (sesi); bawaan RS. */
    public static function aktif(): string
    {
        $kode = rescue(fn () => session(self::KUNCI_SESI), null, false);

        return self::ada($kode) ? $kode : self::BAWAAN;
    }

    public static function pilih(string $kode): void
    {
        session([self::KUNCI_SESI => self::wajib($kode)]);
    }

    public static function info(string $kode): array
    {
        return self::daftar()[self::wajib($kode)];
    }

    public static function nama(string $kode): string
    {
        return self::info($kode)['nama'];
    }

    /** Kode sumber (kunci config, huruf kecil): 'sirus' / 'siklik'. */
    public static function sumber(string $kode): string
    {
        return self::info($kode)['sumber'];
    }

    /** Label sistem sumber untuk layar: 'SIRUS' / 'SIKLIK'. */
    public static function labelSumber(string $kode): string
    {
        return self::info($kode)['label'];
    }

    /** Nilai sikeutxn_jurnal_hdrs.sumber untuk jurnal hasil posting snapshot entitas ini: 'SIRUS' / 'SIKLIK'. */
    public static function sumberJurnal(string $kode): string
    {
        return self::info($kode)['sumber_jurnal'];
    }

    /** Semua nilai sumber jurnal hasil posting snapshot (lintas entitas). */
    public static function semuaSumberJurnal(): array
    {
        return array_values(array_unique(array_column(self::daftar(), 'sumber_jurnal')));
    }

    public static function untukSumber(string $sumber): string
    {
        foreach (self::daftar() as $kode => $info) {
            if ($info['sumber'] === strtolower($sumber)) {
                return $kode;
            }
        }
        throw new RuntimeException("Sumber data '{$sumber}' tidak dikenal (lihat config services.sumber).");
    }

    /**
     * Kunci pengaturan per entitas: RS memakai kunci lama apa adanya (kompatibel), entitas lain "kunci@ENTITAS".
     * Contoh: pembukuan.tahun_mulai (RS), pembukuan.tahun_mulai@KLINIK.
     */
    public static function kunciPengaturan(string $kunci, string $kode): string
    {
        return self::wajib($kode) === self::BAWAAN ? $kunci : "{$kunci}@{$kode}";
    }

    /** Pengaturan per entitas; $warisi = pakai nilai RS bila entitas ini belum mengatur (akun laba: bagan sama). */
    public static function pengaturan(string $kunci, string $kode, bool $warisi = false): string
    {
        $nilai = Pengaturan::ambil(self::kunciPengaturan($kunci, $kode));
        if ($nilai === '' && $warisi && $kode !== self::BAWAAN) {
            return Pengaturan::ambil($kunci);
        }

        return $nilai;
    }

    /** Kunci jejak audit: RS tanpa awalan (sama dengan data lama), entitas lain "KLINIK:202601". */
    public static function kunciAudit(string $kode, string $kunci): string
    {
        return $kode === self::BAWAAN ? $kunci : "{$kode}:{$kunci}";
    }

    /**
     * Ekspresi SQL "awalan nama transaksi" (dipakai keterangan baris jurnal posting): awalan_label sumber yang cocok,
     * selain itu teks sebelum "(" — gaya SIRUS. Awalan dari config, di-escape untuk literal SQL.
     */
    public static function sqlAwalanLabel(string $kode, string $kolom = 'd.txn_name'): string
    {
        $sebelumKurung = "TRIM(SUBSTR({$kolom}, 1, INSTR({$kolom} || '(', '(') - 1))";
        $awalanList = self::info($kode)['awalan_label'];
        if ($awalanList === []) {
            return $sebelumKurung;
        }
        // awalan terpanjang dulu: "CASH IN" tidak tertelan awalan yang lebih pendek
        usort($awalanList, fn (string $kiri, string $kanan) => mb_strlen($kanan) <=> mb_strlen($kiri));
        $kasus = '';
        foreach ($awalanList as $awalan) {
            $literal = str_replace("'", "''", $awalan);
            $kasus .= " WHEN UPPER({$kolom}) LIKE '" . strtoupper($literal) . "%' THEN '{$literal}'";
        }

        return "CASE{$kasus} ELSE {$sebelumKurung} END";
    }
}
