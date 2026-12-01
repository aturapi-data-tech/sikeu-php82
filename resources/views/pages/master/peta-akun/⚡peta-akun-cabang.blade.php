<?php

use Livewire\Component;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\DB;
use App\Support\Entitas;
use App\Support\PetaAkunCabang;

/**
 * PETA PER LABEL CABANG — pengecualian di atas peta akun biasa (App\Support\PetaAkunCabang, database/sql/14).
 * Contoh: SIKLIK 4101 PENJUALAN + label "RJ OBAT…" → Penjualan Obat Klinik; label lain akun itu tetap peta biasa.
 * Dibuka dari toolbar Peta Akun: $this->dispatch('peta-akun-cabang.open').
 * Pratinjau dampak dihitung dari tarikan (snapshot) terakhir entitas ini. Perubahan berlaku untuk posting berikutnya —
 * periode yang sudah disahkan perlu disahkan ulang.
 */
new class extends Component {
    #[Locked]
    public string $entitas = '';

    public array $form = ['acc' => '', 'pola' => '', 'akun' => '', 'keterangan' => ''];

    public function mount(string $entitas): void
    {
        $this->entitas = Entitas::wajib($entitas);
    }

    #[On('peta-akun-cabang.open')]
    public function buka(): void
    {
        abort_unless(auth()->user()?->can('akun.kelola'), 403);
        $this->resetForm();
        unset($this->daftar, $this->dampak);
        $this->dispatch('open-modal', name: 'peta-akun-cabang');
    }

    public function tutup(): void
    {
        $this->dispatch('close-modal', name: 'peta-akun-cabang');
    }

    public function resetForm(): void
    {
        $this->form = ['acc' => '', 'pola' => '', 'akun' => '', 'keterangan' => ''];
        $this->resetErrorBag();
    }

    #[Computed]
    public function daftar(): array
    {
        return PetaAkunCabang::daftar($this->entitas);
    }

    /** Snapshot terakhir berstatus Selesai entitas ini — dasar pratinjau. */
    #[Computed]
    public function snapTerakhir(): ?object
    {
        return DB::table('sikeutxn_snap_hdrs')->where('entitas', $this->entitas)->where('status', 'S')
            ->orderByDesc('periode')->orderByDesc('versi')->first(['snap_id', 'periode', 'versi']);
    }

    #[Computed]
    public function dampak(): array
    {
        $snap = $this->snapTerakhir;
        if (!$snap) {
            return [];
        }
        $hasil = [];
        foreach (PetaAkunCabang::dampak($this->entitas, (int) $snap->snap_id) as $baris) {
            $hasil[$baris['acc'] . '|' . $baris['pola']] = $baris;
        }

        return $hasil;
    }

    #[Computed]
    public function akunSumber(): array
    {
        return DB::table('sikeumst_peta_akun_sirus')->where('entitas', $this->entitas)->orderBy('acc_id_sirus')
            ->pluck('nama_sirus', 'acc_id_sirus')->all();
    }

    #[Computed]
    public function akunSikeu(): array
    {
        return DB::table('sikeumst_akuns')->where('tipe', 'D')->where('aktif', '1')->orderBy('akun_id')->pluck('nama', 'akun_id')->all();
    }

    public function ubah(string $acc, string $pola): void
    {
        $baris = collect($this->daftar)->first(fn ($r) => $r->acc_id_sirus === $acc && $r->pola_label === $pola);
        if ($baris) {
            $this->form = ['acc' => $acc, 'pola' => $pola, 'akun' => (string) $baris->akun_id, 'keterangan' => (string) ($baris->keterangan ?? '')];
        }
    }

    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('akun.kelola'), 403);
        try {
            PetaAkunCabang::simpan($this->entitas, $this->form['acc'], $this->form['pola'], $this->form['akun'], $this->form['keterangan'], auth()->id());
        } catch (\RuntimeException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
            return;
        }
        $this->dispatch('toast', type: 'success', message: 'Peta per label disimpan — berlaku untuk posting berikutnya; sahkan ulang periode yang sudah diposting.');
        $this->resetForm();
        unset($this->daftar, $this->dampak);
    }

    public function hapus(string $acc, string $pola): void
    {
        abort_unless(auth()->user()?->can('akun.kelola'), 403);
        PetaAkunCabang::hapus($this->entitas, $acc, $pola);
        $this->dispatch('toast', type: 'success', message: "Pola \"{$pola}\" dihapus — baris itu kembali ke peta biasa akun {$acc}.");
        unset($this->daftar, $this->dampak);
    }
};
?>

<div>
    <x-modal name="peta-akun-cabang" size="4xl">
        <div class="flex flex-col">
            <x-modul-dokumen.header judul="Peta per Label Cabang — {{ Entitas::nama($entitas) }}"
                ikon="M4 6h16M4 12h10M4 18h6" tutupAlpine="$wire.tutup()">
                Memecah satu akun sumber menurut awalan label transaksinya (mis. 4101 + "RJ OBAT" → Penjualan Obat). Label yang
                tak cocok pola mana pun tetap memakai peta biasa.
            </x-modul-dokumen.header>
            <div class="p-5 space-y-4 text-sm bg-canvas text-body dark:bg-gray-900 dark:text-gray-300">
                <div class="grid grid-cols-1 gap-3 p-4 border md:grid-cols-12 rounded-xl border-hairline dark:border-gray-700">
                    <div class="md:col-span-3">
                        <x-input-label value="Akun sumber" />
                        <x-select-input wire:model="form.acc" class="w-full mt-1">
                            <option value="">— pilih —</option>
                            @foreach ($this->akunSumber as $acc => $nama)
                                <option value="{{ $acc }}">{{ $acc }} {{ $nama }}</option>
                            @endforeach
                        </x-select-input>
                    </div>
                    <div class="md:col-span-3">
                        <x-input-label value="Awalan label" />
                        <x-text-input wire:model="form.pola" class="w-full mt-1 uppercase" placeholder="RJ OBAT" />
                    </div>
                    <div class="md:col-span-4">
                        <x-input-label value="Akun SIKEU" />
                        <x-select-input wire:model="form.akun" class="w-full mt-1">
                            <option value="">— pilih —</option>
                            @foreach ($this->akunSikeu as $akunId => $nama)
                                <option value="{{ $akunId }}">{{ $akunId }} {{ $nama }}</option>
                            @endforeach
                        </x-select-input>
                    </div>
                    <div class="md:col-span-2">
                        <x-input-label value="Keterangan" />
                        <x-text-input wire:model="form.keterangan" class="w-full mt-1" />
                    </div>
                    <div class="flex justify-end gap-2 md:col-span-12">
                        <x-secondary-button type="button" wire:click="resetForm">Kosongkan</x-secondary-button>
                        <x-primary-button type="button" wire:click="simpan" wire:loading.attr="disabled" wire:target="simpan">Simpan</x-primary-button>
                    </div>
                </div>

                <div class="overflow-auto border max-h-96 rounded-xl border-hairline dark:border-gray-700">
                    <table class="ds-table ds-table-entri">
                        <thead class="sticky top-0">
                            <tr>
                                <th>Akun sumber</th><th>Awalan label</th><th>Akun SIKEU</th>
                                <th class="ds-r">
                                    Dampak
                                    @if ($this->snapTerakhir)
                                        <span class="font-normal text-muted">({{ substr($this->snapTerakhir->periode, 4, 2) }}/{{ substr($this->snapTerakhir->periode, 0, 4) }} v{{ $this->snapTerakhir->versi }})</span>
                                    @endif
                                </th>
                                <th class="ds-c">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->daftar as $baris)
                                @php $d = $this->dampak[$baris->acc_id_sirus . '|' . $baris->pola_label] ?? null; @endphp
                                <tr wire:key="pc-{{ $baris->acc_id_sirus }}-{{ $baris->pola_label }}">
                                    <td class="font-mono text-xs">{{ $baris->acc_id_sirus }}</td>
                                    <td class="font-mono text-xs">{{ $baris->pola_label }}…</td>
                                    <td><span class="font-mono text-xs">{{ $baris->akun_id }}</span> {{ $baris->nama_akun }}</td>
                                    <td class="ds-r text-xs">
                                        @if ($d === null)
                                            <span class="text-muted">—</span>
                                        @elseif ($d['baris'] === 0)
                                            <span class="text-muted">tidak ada baris</span>
                                        @else
                                            {{ number_format($d['baris']) }} baris · {{ number_format($d['debit'] + $d['kredit'], 0, ',', '.') }}
                                        @endif
                                    </td>
                                    <td class="ds-c">
                                        <div class="flex justify-center gap-1">
                                            <x-secondary-button kecil type="button" wire:click="ubah('{{ $baris->acc_id_sirus }}', '{{ $baris->pola_label }}')">Ubah</x-secondary-button>
                                            <x-hapus-button wire:click="hapus('{{ $baris->acc_id_sirus }}', '{{ $baris->pola_label }}')"
                                                confirm="Hapus pola {{ $baris->pola_label }}? Baris itu kembali ke peta biasa." />
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-6 italic text-center text-muted">Belum ada peta per label — semua akun memakai peta biasa.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex gap-2 px-3 py-2 rounded-lg bg-warning-soft text-fg-warning">
                    <x-ikon-peringatan />
                    <p>Pola yang saling awalan untuk akun yang sama ditolak (satu transaksi tak boleh cocok dua pola). Perubahan berlaku untuk
                        posting berikutnya — periode yang sudah disahkan perlu disahkan ulang dari Tarik Data.</p>
                </div>
            </div>
        </div>
    </x-modal>
</div>
