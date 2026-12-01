<?php

namespace Tests\Feature;

use App\Support\BaganAkun;
use App\Support\BukuBesar;
use App\Support\SnapshotJurnal;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * UJI UJUNG-KE-UJUNG entitas KLINIK di Oracle SIKEU lokal (bukan sqlite): tarik snapshot dari SIKLIK palsu (Http::fake)
 * → periksa peta → petakan → sahkan & posting → buku RS tidak berubah. SELURUHNYA DI DALAM TRANSAKSI YANG DI-ROLLBACK.
 *
 * Hanya jalan bila: SIKEU_UJI_ORACLE=1 dan DDL 12_multi_sumber_entitas.sql sudah terpasang (kolom ENTITAS ada).
 *   SIKEU_UJI_ORACLE=1 php artisan test tests/Feature/MultiSumberOracleTest.php
 * Jangan jalankan terhadap DB produksi.
 */
class MultiSumberOracleTest extends TestCase
{
    private const PERIODE = '209901';

    protected function setUp(): void
    {
        parent::setUp();
        if (!env('SIKEU_UJI_ORACLE')) {
            $this->markTestSkipped('Set SIKEU_UJI_ORACLE=1 untuk menguji ke Oracle SIKEU lokal.');
        }
        config(['database.default' => 'oracle', 'cache.default' => 'array',
            'services.sumber.siklik.url' => 'http://siklik.test', 'services.sumber.siklik.user' => 'u', 'services.sumber.siklik.password' => 'p']);
        DB::purge();
        $terpasang = (int) DB::selectOne("SELECT COUNT(*) AS c FROM user_tab_columns WHERE table_name = 'SIKEUTXN_SNAP_HDRS' AND column_name = 'ENTITAS'")->c;
        if ($terpasang === 0) {
            $this->markTestSkipped('DDL 12_multi_sumber_entitas.sql belum terpasang (php artisan migrate).');
        }
        Cache::flush();
    }

    public function test_tarik_petakan_posting_klinik_terpisah_dari_rs(): void
    {
        // dua akun detail SIKEU apa pun sebagai tujuan peta
        $akunList = DB::table('sikeumst_akuns')->where('tipe', 'D')->where('aktif', '1')->orderBy('akun_id')->limit(2)->pluck('akun_id')->all();
        $this->assertCount(2, $akunList);
        // akun SIKLIK '1101' sengaja KEMBAR dengan kode yang mungkin ada di peta RS
        $accKembar = (string) (DB::table('sikeumst_peta_akun_sirus')->where('entitas', 'RS')->orderBy('acc_id_sirus')->value('acc_id_sirus') ?? '1101');

        Http::fake([
            'siklik.test/api/sikeu/token' => Http::response(['token' => 'T', 'token_type' => 'bearer', 'expires_in' => 3600]),
            'siklik.test/api/sikeu/cabang' => Http::response(['api_versi' => 1, 'sumber_sistem' => 'siklik', 'jumlah' => 1,
                'cabang' => [['no' => 1, 'kunci' => 'sk-bayar-rj', 'sumber' => 'RJ', 'label' => 'BAYAR RJ']]]),
            'siklik.test/api/sikeu/jurnal/*' => Http::response(['tahun' => 2099, 'bulan' => 1, 'cabang' => ['no' => 1, 'kunci' => 'sk-bayar-rj', 'sumber' => 'RJ'],
                'jumlah' => 2, 'baris' => [
                    ['txn_name' => 'BAYAR RJ TUNAI BUDI', 'txn_acc' => $accKembar, 'txn_acc_k' => 'UJ4101', 'shift' => '1', 'txn_date' => '2099-01-05 09:00:00', 'txn_d' => 150000, 'txn_k' => 0],
                    ['txn_name' => 'BAYAR RJ TUNAI BUDI', 'txn_acc' => 'UJ4101', 'txn_acc_k' => $accKembar, 'shift' => '1', 'txn_date' => '2099-01-05 09:00:00', 'txn_d' => 0, 'txn_k' => 150000],
                ]]),
        ]);

        DB::beginTransaction();
        try {
            $petaRsSebelum = DB::table('sikeumst_peta_akun_sirus')->where('entitas', 'RS')->orderBy('acc_id_sirus')->get()->toJson();
            $jurnalRsSebelum = DB::table('sikeutxn_jurnal_hdrs')->where('entitas', 'RS')->count();

            // 1. tarik snapshot KLINIK
            $snapshot = new SnapshotJurnal();
            $snapId = $snapshot->mulai('KLINIK', self::PERIODE, null);
            do {
                $kemajuan = $snapshot->prosesBerikut($snapId, 5);
            } while ($kemajuan['status'] === SnapshotJurnal::STATUS_PROSES);
            $this->assertSame(SnapshotJurnal::STATUS_SELESAI, $kemajuan['status'], (string) $kemajuan['pesan']);
            $this->assertSame('KLINIK', DB::table('sikeutxn_snap_hdrs')->where('snap_id', $snapId)->value('entitas'));

            // 2. pemisahan: buku RS menolak snapshot KLINIK
            try {
                (new BukuBesar('RS'))->akunBelumSiap($snapId);
                $this->fail('Snapshot KLINIK tidak boleh dibaca buku RS');
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString('entitas KLINIK', $exception->getMessage());
            }

            // 3. periksa peta: kedua akun belum dipetakan di KLINIK walau kodenya ada di peta RS
            $bukuKlinik = new BukuBesar('KLINIK');
            $this->assertEqualsCanonicalizing([$accKembar, 'UJ4101'], $bukuKlinik->akunBelumSiap($snapId));
            $bukuKlinik->bukaTahun(2099, null);
            try {
                $bukuKlinik->sahkanDanPosting($snapId, null);
                $this->fail('Posting tanpa peta harus ditolak');
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString('belum dipetakan', $exception->getMessage());
            }

            // 4. usulan hanya untuk nama sama persis (KAS KLINIK ≠ nama RS) → tidak mengusulkan akun kembar bernama beda
            $usulan = BaganAkun::usulanPeta('KLINIK', [$accKembar => ['acc_id' => $accKembar, 'acc_name' => 'NAMA YANG PASTI BEDA']]);
            $this->assertSame([], $usulan);

            // 5. petakan di KLINIK lalu posting
            foreach ([$accKembar => $akunList[0], 'UJ4101' => $akunList[1]] as $acc => $akunId) {
                DB::table('sikeumst_peta_akun_sirus')->insert(['entitas' => 'KLINIK', 'acc_id_sirus' => $acc, 'akun_id' => $akunId, 'created_at' => now()]);
            }
            $this->assertSame([], $bukuKlinik->akunBelumSiap($snapId));
            $hasil = $bukuKlinik->sahkanDanPosting($snapId, null);
            $this->assertSame(1, $hasil['jurnal']);
            $this->assertEquals(150000.0, $hasil['debit']);

            $jurnal = DB::table('sikeutxn_jurnal_hdrs')->where('entitas', 'KLINIK')->where('periode', self::PERIODE)->first();
            $this->assertSame('SIKLIK', $jurnal->sumber);
            $this->assertStringStartsWith('SK-' . self::PERIODE, $jurnal->no_jurnal);
            $this->assertSame('BAYAR RJ (1 trx)', DB::table('sikeutxn_jurnal_dtls')->where('jurnal_id', $jurnal->jurnal_id)->where('debit', '>', 0)->value('keterangan'));

            // 6. neraca saldo KLINIK seimbang & berisi; buku RS tidak tersentuh
            $neraca = $bukuKlinik->neracaSaldo(self::PERIODE);
            $this->assertEquals($neraca['total']['mutasi_debit'], $neraca['total']['mutasi_kredit']);
            $this->assertEquals(150000.0, $neraca['total']['mutasi_debit']);
            $this->assertSame(0.0, (new BukuBesar('RS'))->neracaSaldo(self::PERIODE)['total']['mutasi_debit']);
            $this->assertSame($petaRsSebelum, DB::table('sikeumst_peta_akun_sirus')->where('entitas', 'RS')->orderBy('acc_id_sirus')->get()->toJson());
            $this->assertSame($jurnalRsSebelum, DB::table('sikeutxn_jurnal_hdrs')->where('entitas', 'RS')->count());
        } finally {
            DB::rollBack();
        }
        $this->assertSame(0, DB::table('sikeutxn_snap_hdrs')->where('entitas', 'KLINIK')->where('periode', self::PERIODE)->count(), 'rollback bersih');
    }
}
