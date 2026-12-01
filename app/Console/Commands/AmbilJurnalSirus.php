<?php

namespace App\Console\Commands;

use App\Support\Entitas;
use App\Support\SnapshotJurnal;
use Illuminate\Console\Command;

/**
 * Ambil snapshot jurnal SUMBER satu periode dari baris perintah — untuk cutoff terjadwal (cron) atau periode besar.
 * Mesin sama dengan layar Pembukuan > Tarik Data (App\Support\SnapshotJurnal). Versi berstatus Proses dilanjutkan.
 * Entitas menentukan sumbernya (RS → SIRUS, KLINIK → SIKLIK); bawaan RS.
 *
 *   php artisan sikeu:ambil-jurnal 202610
 *   php artisan sikeu:ambil-jurnal 202610 --entitas=KLINIK
 */
class AmbilJurnalSirus extends Command
{
    protected $signature = 'sikeu:ambil-jurnal {periode : Periode YYYYMM} {--entitas=RS : Entitas pembukuan (RS / KLINIK)}';

    protected $description = 'Ambil jurnal sumber (SIRUS / SIKLIK) satu periode sebagai snapshot versi baru (cutoff) per entitas';

    public function handle(): int
    {
        $periode = (string) $this->argument('periode');
        if (!SnapshotJurnal::periodeValid($periode)) {
            $this->error('Periode harus YYYYMM, mis. 202610.');
            return self::FAILURE;
        }

        $entitas = strtoupper((string) $this->option('entitas'));
        if (!Entitas::ada($entitas)) {
            $this->error('Entitas tidak dikenal. Pilihan: ' . implode(', ', array_keys(Entitas::daftar())) . '.');
            return self::FAILURE;
        }

        $snapshotJurnal = new SnapshotJurnal();
        $snapId = $snapshotJurnal->mulai($entitas, $periode, null);
        $this->info("Snapshot #{$snapId} entitas {$entitas} (" . Entitas::labelSumber($entitas) . ") periode {$periode} dimulai.");

        do {
            $kemajuan = $snapshotJurnal->prosesBerikut($snapId, 30);
            $this->line("  {$kemajuan['cabang_selesai']}/{$kemajuan['jumlah_cabang']} cabang");
        } while ($kemajuan['status'] === SnapshotJurnal::STATUS_PROSES);

        if ($kemajuan['status'] === SnapshotJurnal::STATUS_GAGAL) {
            $this->error('Gagal: ' . ($kemajuan['pesan'] ?? 'galat tak dikenal'));
            return self::FAILURE;
        }
        $this->info('Selesai.');

        return self::SUCCESS;
    }
}
