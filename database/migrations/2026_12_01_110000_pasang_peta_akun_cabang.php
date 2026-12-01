<?php

use App\Support\SkripSql;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Peta akun per label cabang: menjalankan database/sql/14_peta_akun_cabang.sql
 * (sumber struktur tetap file SQL itu — pola 2026_11_20_100000_pasang_struktur_pembukuan).
 *
 * PENANDA "sudah terpasang": tabel SIKEUMST_PETA_AKUN_CABANGS ada.
 * Server yang sudah menjalankan file 14 lewat SQL*Plus → dilewati.
 * down() sengaja kosong: pembongkaran = bagian ROLLBACK file 14, dijalankan manual oleh DBA.
 */
return new class extends Migration {
    public function up(): void
    {
        $namaFile = '14_peta_akun_cabang.sql';
        if ($this->sudahTerpasang()) {
            $this->catat("{$namaFile} — sudah terpasang, dilewati");
            return;
        }
        $jumlah = SkripSql::jalankan(database_path("sql/{$namaFile}"));
        $this->catat("{$namaFile} — {$jumlah} pernyataan dijalankan");
    }

    public function down(): void
    {
        // Sengaja kosong — lihat docblock.
    }

    private function sudahTerpasang(): bool
    {
        return (int) (DB::selectOne("SELECT COUNT(*) AS c FROM user_tables WHERE table_name = 'SIKEUMST_PETA_AKUN_CABANGS'")->c ?? 0) > 0;
    }

    private function catat(string $pesan): void
    {
        if (app()->runningInConsole()) {
            fwrite(STDOUT, "    {$pesan}\n");
        }
    }
};
