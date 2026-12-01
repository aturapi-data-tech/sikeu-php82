@props([
    // entitas halaman ini (properti #[Locked] $entitas yang diisi saat mount dari App\Support\Entitas::aktif())
    'entitas' => \App\Support\Entitas::aktif(),
])

{{--
  Pemilih ENTITAS pembukuan (RS / Klinik — buku terpisah). Penggunaan, di bawah x-page-title:
      <x-pilih-entitas :entitas="$entitas" />
  Klik = simpan ke sesi (route entitas.pilih) lalu muat ulang halaman ini penuh (bukan wire:navigate) supaya
  properti $entitas halaman ikut berganti.
--}}
@php($daftarEntitas = \App\Support\Entitas::daftar())
<div {{ $attributes->class('flex flex-wrap items-center gap-2 px-6 pt-3 text-sm') }}>
    <span class="text-muted dark:text-gray-400">Entitas pembukuan:</span>
    <div class="inline-flex overflow-hidden border rounded-base border-default-medium" role="group" aria-label="Pilih entitas pembukuan">
        @foreach ($daftarEntitas as $kode => $info)
            <a href="{{ route('entitas.pilih', $kode) }}"
                @if ($kode === $entitas) aria-current="true" @endif
                title="Buku {{ $info['nama'] }} — data dari {{ $info['label'] }}"
                @class([
                    'px-3 py-1.5 font-medium transition-colors duration-150 focus:outline-none focus:ring-4 focus:ring-brand-medium',
                    'border-l border-default-medium' => !$loop->first,
                    'text-white bg-brand dark:bg-brand-lime dark:text-ink' => $kode === $entitas,
                    'text-body bg-neutral-secondary-medium hover:bg-neutral-tertiary-medium hover:text-heading dark:text-gray-200' => $kode !== $entitas,
                ])>
                {{ $info['nama'] }} <span class="text-xs opacity-75">({{ $info['label'] }})</span>
            </a>
        @endforeach
    </div>
</div>
