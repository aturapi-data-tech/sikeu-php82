<?php

namespace App\Http\Controllers;

use App\Support\Entitas;
use Illuminate\Http\RedirectResponse;

/**
 * Ganti entitas pembukuan yang sedang dikerjakan (RS / KLINIK) — disimpan di sesi, lalu kembali ke halaman asal
 * (dimuat ulang penuh: halaman Livewire menyalin entitas ke properti terkunci saat mount).
 */
class PilihEntitasController extends Controller
{
    public function __invoke(string $kode): RedirectResponse
    {
        abort_unless(Entitas::ada(strtoupper($kode)), 404);
        Entitas::pilih(strtoupper($kode));

        return redirect()->to(url()->previous(route('dashboard')));
    }
}
