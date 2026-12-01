<?php

use App\Support\SkripSql;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Multi-sumber (RS dari SIRUS, KLINIK dari SIKLIK, pembukuan terpisah): menjalankan database/sql/12_multi_sumber_entitas.sql
 * (sumber struktur tetap file SQL itu — pola 2026_11_20_100000_pasang_struktur_pembukuan).
 *
 * PENANDA "sudah terpasang": indeks idx_sikeu_jurnal_periode berkolom ENTITAS (dibuat paling akhir oleh file 12).
 * Server yang sudah menjalankan file 12 lewat SQL*Plus → dilewati.
 * down() sengaja kosong: pembongkaran = bagian ROLLBACK file 12, dijalankan manual oleh DBA.
 */
return new class extends Migration {
    public function up(): void
    {
        $namaFile = '12_multi_sumber_entitas.sql';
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
        return (int) (DB::selectOne(
            "SELECT COUNT(*) AS c FROM user_ind_columns WHERE index_name = 'IDX_SIKEU_JURNAL_PERIODE' AND column_name = 'ENTITAS'",
        )->c ?? 0) > 0;
    }

    private function catat(string $pesan): void
    {
        if (app()->runningInConsole()) {
            fwrite(STDOUT, "    {$pesan}\n");
        }
    }
};
