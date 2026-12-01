<?php

use Livewire\Component;
use App\Support\Entitas;
use App\Support\SumberApi;

/**
 * SAMBUNGAN SUMBER DATA — uji API tiap sumber (SIRUS rumah sakit, SIKLIK klinik; /api/sikeu, JWT, baca saja):
 * pengaturan .env, login token, katalog cabang jurnal (+ sistem yang menjawab), bagan akun.
 * Logika di App\Support\SumberApi::ujiSambungan().
 */
new class extends Component {
    /** @var array<string, array<int, array{judul: string, lulus: bool, keterangan: string}>> kode sumber => hasil */
    public array $hasilPeriksa = [];

    public ?string $waktuPeriksa = null;

    public function periksa(): void
    {
        $this->hasilPeriksa = [];
        foreach (Entitas::daftar() as $info) {
            $this->hasilPeriksa[$info['sumber']] = SumberApi::untuk($info['sumber'])->ujiSambungan();
        }
        $this->waktuPeriksa = now()->format('d/m/Y H:i:s');
    }
};
?>

<div>
    <x-page-title title="Sambungan Sumber Data"
        subtitle="Uji API SIRUS (rumah sakit) & SIKLIK (klinik) — login token, katalog cabang jurnal, bagan akun" />

    <div class="w-full min-h-[calc(100vh-5rem)] bg-surface-soft dark:bg-gray-900">
        <div class="max-w-3xl px-6 pt-4 pb-6 mx-auto space-y-4">

            <div class="p-4 text-sm border rounded-xl border-blue-200 bg-blue-50 text-blue-900 dark:border-blue-800/40 dark:bg-blue-900/20 dark:text-blue-100">
                SIKEU membaca tiap sumber lewat <b>API baca-saja</b> (<code>/api/sikeu</code>, token JWT); tiap sumber = satu
                entitas dengan <b>buku terpisah</b>. Atur di <code>.env</code> SIKEU: <code>SIKEU_SIRUS_API_URL/USER/PASSWORD</code>
                (nama lama <code>SIKEU_API_*</code> tetap dibaca) dan <code>SIKEU_SIKLIK_API_URL/USER/PASSWORD</code>;
                di server sumber isi <code>SIKEU_API_JWT_SECRET</code> dan buat akunnya dengan <code>php artisan sikeu-api:akun</code>.
            </div>

            <div class="flex items-center gap-3">
                <x-primary-button type="button" wire:click="periksa" wire:loading.attr="disabled" wire:target="periksa">
                    <span wire:loading.remove wire:target="periksa" class="inline-flex items-center gap-2"><x-ikon nama="cari" /> Periksa Sambungan</span>
                    <span wire:loading wire:target="periksa">Memeriksa…</span>
                </x-primary-button>
                @if ($waktuPeriksa)
                    <span class="text-xs text-muted dark:text-gray-400">Diperiksa {{ $waktuPeriksa }}</span>
                @endif
            </div>

            @foreach ($hasilPeriksa as $kodeSumber => $hasilSumber)
                @php($infoSumber = collect(Entitas::daftar())->firstWhere('sumber', $kodeSumber))
                <h2 class="pt-2 text-sm font-semibold text-ink dark:text-white">
                    {{ $infoSumber['label'] ?? strtoupper($kodeSumber) }} — entitas {{ $infoSumber['nama'] ?? '' }} ({{ $infoSumber['kode'] ?? '' }})
                </h2>
                <ul class="overflow-hidden border divide-y rounded-xl border-hairline divide-hairline bg-surface-card dark:bg-gray-800 dark:border-gray-700 dark:divide-gray-700">
                    @foreach ($hasilSumber as $hasil)
                        <li class="flex items-start gap-3 px-4 py-3">
                            <span @class([
                                'mt-0.5 inline-flex shrink-0 items-center justify-center w-6 h-6 rounded-full text-xs font-bold',
                                'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200' => $hasil['lulus'],
                                'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-200' => !$hasil['lulus'],
                            ]) aria-hidden="true">
                                @if ($hasil['lulus'])
                                    <x-ikon nama="setujui" ukuran="w-3.5 h-3.5" />
                                @else
                                    <x-ikon-peringatan />
                                @endif
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-ink dark:text-white">
                                    {{ $hasil['judul'] }}
                                    <span class="sr-only">{{ $hasil['lulus'] ? '(lulus)' : '(gagal)' }}</span>
                                </p>
                                <p class="text-sm break-words text-body dark:text-gray-300">{{ $hasil['keterangan'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </div>
    </div>
</div>
