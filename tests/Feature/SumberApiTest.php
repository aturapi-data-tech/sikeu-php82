<?php

namespace Tests\Feature;

use App\Support\BaganAkun;
use App\Support\BukuBesar;
use App\Support\Entitas;
use App\Support\SumberApi;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

/**
 * Multi-sumber tanpa database: klien API per sumber (Http::fake dengan kontrak /api/sikeu), pemisahan token,
 * pemeriksaan sistem yang menjawab, kode akun kembar antar-sumber, awalan label per sumber.
 */
class SumberApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'cache.default' => 'array',
            'services.sumber.sirus.url' => 'http://sirus.test', 'services.sumber.sirus.user' => 'u-rs', 'services.sumber.sirus.password' => 'p-rs',
            'services.sumber.siklik.url' => 'http://siklik.test', 'services.sumber.siklik.user' => 'u-kl', 'services.sumber.siklik.password' => 'p-kl',
        ]);
        Cache::flush();
    }

    /** Kontrak API kedua sumber; akun 1101 ada di KEDUANYA dengan nama berbeda (kode legacy kembar). */
    private function palsukanApi(bool $siklikMenjawabSebagaiSirus = false): void
    {
        Http::fake([
            'sirus.test/api/sikeu/token' => Http::response(['token' => 'TOKEN-RS', 'token_type' => 'bearer', 'expires_in' => 3600]),
            'siklik.test/api/sikeu/token' => Http::response(['token' => 'TOKEN-KL', 'token_type' => 'bearer', 'expires_in' => 3600]),
            'sirus.test/api/sikeu/akun' => Http::response(['akun' => [
                ['acc_id' => '1101', 'acc_name' => 'KAS RS', 'acc_group' => '1', 'active_status' => '1', 'dk_status' => 'D'],
            ]]),
            'siklik.test/api/sikeu/akun' => Http::response(['akun' => [
                ['acc_id' => '1101', 'acc_name' => 'KAS KLINIK', 'acc_group' => '1', 'active_status' => '1', 'dk_status' => 'D'],
                ['acc_id' => '4101', 'acc_name' => 'PENDAPATAN RJ', 'acc_group' => '4', 'active_status' => '1', 'dk_status' => 'K'],
            ]]),
            'sirus.test/api/sikeu/cabang' => Http::response(['jumlah' => 1, 'cabang' => [['no' => 1, 'kunci' => 'abc', 'sumber' => 'RJ', 'label' => "'BAYAR_RJ (' || x"]]]),
            'siklik.test/api/sikeu/cabang' => Http::response($siklikMenjawabSebagaiSirus
                ? ['jumlah' => 1, 'cabang' => [['no' => 1, 'kunci' => 'abc', 'sumber' => 'RJ', 'label' => 'x']]]
                : ['api_versi' => 1, 'sumber_sistem' => 'siklik', 'jumlah' => 2, 'cabang' => [
                    ['no' => 1, 'kunci' => 'k1', 'sumber' => 'RJ', 'label' => 'BAYAR RJ'],
                    ['no' => 2, 'kunci' => 'k2', 'sumber' => 'SLS', 'label' => 'SLS APOTEK'],
                ]]),
        ]);
    }

    public function test_entitas_dari_config(): void
    {
        $daftar = Entitas::daftar();
        $this->assertSame(['RS', 'KLINIK'], array_keys($daftar));
        $this->assertSame('SIKLIK', Entitas::sumberJurnal('KLINIK'));
        $this->assertSame('SIRUS', Entitas::sumberJurnal('RS'));
        $this->assertSame('siklik', Entitas::sumber('KLINIK'));
        $this->assertSame('KLINIK', Entitas::untukSumber('siklik'));
        $this->assertSame('RS', Entitas::aktif(), 'sesi kosong → RS (data lama)');
        $this->assertSame('pembukuan.tahun_mulai', Entitas::kunciPengaturan('pembukuan.tahun_mulai', 'RS'));
        $this->assertSame('pembukuan.tahun_mulai@KLINIK', Entitas::kunciPengaturan('pembukuan.tahun_mulai', 'KLINIK'));
        $this->assertSame('KLINIK:202601', Entitas::kunciAudit('KLINIK', '202601'));
        $this->expectException(RuntimeException::class);
        Entitas::wajib('XX');
    }

    public function test_env_lama_tetap_dibaca_untuk_sirus(): void
    {
        $config = require config_path('services.php');
        $this->assertSame(env('SIKEU_SIRUS_API_URL') ?: env('SIKEU_API_URL'), $config['sumber']['sirus']['url']);
        $this->assertSame(env('SIKEU_SIRUS_API_USER') ?: env('SIKEU_API_USER'), $config['sumber']['sirus']['user']);
        $this->assertSame('KLINIK', $config['sumber']['siklik']['entitas']);
    }

    public function test_token_terpisah_per_sumber(): void
    {
        $this->palsukanApi();
        SumberApi::untuk('sirus')->get('akun');
        SumberApi::untuk('siklik')->get('akun');

        Http::assertSent(fn (Request $request) => $request->url() === 'http://siklik.test/api/sikeu/akun'
            && $request->hasHeader('Authorization', 'Bearer TOKEN-KL'));
        Http::assertSent(fn (Request $request) => $request->url() === 'http://sirus.test/api/sikeu/akun'
            && $request->hasHeader('Authorization', 'Bearer TOKEN-RS'));
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'siklik.test') && $request->hasHeader('Authorization', 'Bearer TOKEN-RS'));
        $this->assertSame('TOKEN-RS', Cache::get('sikeu.sirus-api-token'));
        $this->assertSame('TOKEN-KL', Cache::get('sikeu.sumber-api-token.siklik'));
    }

    public function test_cabang_siklik_diterima(): void
    {
        $this->palsukanApi();
        $this->assertCount(2, SumberApi::untuk('siklik')->cabang());
        $this->assertCount(1, SumberApi::untuk('sirus')->cabang(), 'SIRUS tanpa sumber_sistem dianggap sirus');
    }

    /** URL SIKLIK yang keliru mengarah ke server SIRUS → ditolak, jurnal RS tak masuk buku Klinik. */
    public function test_cabang_dari_sistem_lain_ditolak(): void
    {
        $this->palsukanApi(siklikMenjawabSebagaiSirus: true);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("bukan 'siklik'");
        SumberApi::untukEntitas('KLINIK')->cabang();
    }

    public function test_token_kedaluwarsa_dicoba_ulang_sekali(): void
    {
        $panggilan = 0;
        Http::fake([
            'siklik.test/api/sikeu/token' => Http::sequence()->push(['token' => 'LAMA'])->push(['token' => 'BARU']),
            'siklik.test/api/sikeu/akun' => function (Request $request) use (&$panggilan) {
                $panggilan++;

                return $request->hasHeader('Authorization', 'Bearer BARU') ? Http::response(['akun' => []]) : Http::response([], 401);
            },
        ]);
        $this->assertSame(['akun' => []], SumberApi::untuk('siklik')->get('akun'));
        $this->assertSame(2, $panggilan);
    }

    public function test_kode_akun_kembar_terpisah_per_entitas(): void
    {
        $this->palsukanApi();
        $akunRs = BaganAkun::akunSumberList('RS');
        $akunKlinik = BaganAkun::akunSumberList('KLINIK');
        $this->assertSame('KAS RS', $akunRs['1101']['acc_name']);
        $this->assertSame('KAS KLINIK', $akunKlinik['1101']['acc_name']);
        $this->assertArrayNotHasKey('4101', $akunRs);
    }

    public function test_awalan_label_per_sumber(): void
    {
        $sqlKlinik = Entitas::sqlAwalanLabel('KLINIK');
        $this->assertStringStartsWith('CASE', $sqlKlinik);
        $this->assertStringContainsString("LIKE 'BAYAR RJ%' THEN 'BAYAR RJ'", $sqlKlinik);
        // awalan terpanjang diuji lebih dulu
        $this->assertLessThan(strpos($sqlKlinik, "'SLS%'"), strpos($sqlKlinik, "'RJ JD TRANSAKSI%'"));
        $this->assertStringStartsWith('TRIM(SUBSTR(', Entitas::sqlAwalanLabel('RS'), 'SIRUS: teks sebelum "("');

        $this->assertSame('BAYAR_RJ', BukuBesar::labelCabangBaca("'BAYAR_RJ (' || rj_no"));
        $this->assertSame('SLS APOTEK', BukuBesar::labelCabangBaca('SLS APOTEK'));
        $this->assertSame('', BukuBesar::labelCabangBaca('a.x || b.y'));
        $this->assertTrue(BukuBesar::sumberSnapshot('SIKLIK'));
        $this->assertFalse(BukuBesar::sumberSnapshot('MANUAL'));
    }

    public function test_pemilih_entitas_dan_layar_sambungan(): void
    {
        $html = Blade::render('<x-pilih-entitas entitas="KLINIK" />');
        $this->assertStringContainsString(route('entitas.pilih', 'RS'), $html);
        $this->assertStringContainsString(route('entitas.pilih', 'KLINIK'), $html);
        $this->assertMatchesRegularExpression('/aria-current="true"[^>]*>\s*Klinik/', $html);

        $this->palsukanApi();
        Livewire::test('pages::sistem.sambungan-sirus.sambungan-sirus')
            ->call('periksa')
            ->assertSee('SIRUS')->assertSee('SIKLIK')
            ->assertSee('2 baris terbaca (sistem siklik)')
            ->assertSee('1 baris terbaca (sistem sirus)');
    }
}
