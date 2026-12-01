<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Klien API SUMBER DATA (SIRUS rumah sakit, SIKLIK klinik, …) — BACA SAJA, JWT. Satu instance = satu sumber:
 *
 *   SumberApi::untuk('siklik')->get('cabang');
 *   SumberApi::untukEntitas('KLINIK')->get("jurnal/2026/01", ['cabang' => 3]);
 *
 * Kontrak sama untuk semua sumber: POST {path}/token {username,password} → {token}; GET akun / cabang /
 * jurnal/{YYYY}/{MM}?cabang=N / saldo-awal/{YYYY}. Kredensial di config services.sumber.{kode}.{url,user,password,path}.
 * Token di-cache PER SUMBER (kunci berbeda) — token SIRUS tidak pernah terkirim ke SIKLIK dan sebaliknya.
 * SIKEU tidak pernah menulis ke sumber: klien ini hanya punya GET (dan POST /token untuk login).
 */
class SumberApi
{
    private function __construct(private readonly string $sumber)
    {
    }

    public static function untuk(string $sumber): self
    {
        $sumber = strtolower(trim($sumber));
        if (!is_array(config("services.sumber.{$sumber}"))) {
            throw new RuntimeException("Sumber data '{$sumber}' tidak dikenal (lihat config services.sumber).");
        }

        return new self($sumber);
    }

    public static function untukEntitas(string $entitas): self
    {
        return self::untuk(Entitas::sumber($entitas));
    }

    public function kode(): string
    {
        return $this->sumber;
    }

    public function label(): string
    {
        return (string) $this->konfigurasi('label', strtoupper($this->sumber));
    }

    private function konfigurasi(string $kunci, mixed $bawaan = null): mixed
    {
        return config("services.sumber.{$this->sumber}.{$kunci}", $bawaan);
    }

    private function kunciCacheToken(): string
    {
        // kunci lama SIRUS dipertahankan supaya token yang sedang ter-cache tetap terpakai sesudah pembaruan
        return $this->sumber === 'sirus' ? 'sikeu.sirus-api-token' : "sikeu.sumber-api-token.{$this->sumber}";
    }

    public function aktif(): bool
    {
        return (string) $this->konfigurasi('url', '') !== '' && (string) $this->konfigurasi('user', '') !== '';
    }

    public function alamat(): string
    {
        return rtrim((string) $this->konfigurasi('url', ''), '/') . '/' . trim((string) $this->konfigurasi('path', '/api/sikeu'), '/');
    }

    private function token(bool $tokenSegar = false): string
    {
        if (!$this->aktif()) {
            throw new RuntimeException("API {$this->label()} belum diatur (url / user / password sumber '{$this->sumber}' di .env).");
        }
        if ($tokenSegar) {
            Cache::forget($this->kunciCacheToken());
        }

        return Cache::remember($this->kunciCacheToken(), now()->addMinutes(45), function () {
            $respon = Http::acceptJson()->timeout(20)->post($this->alamat() . '/token', [
                'username' => $this->konfigurasi('user'), 'password' => $this->konfigurasi('password'),
            ]);
            if (!$respon->ok() || !$respon->json('token')) {
                throw new RuntimeException("Gagal login API {$this->label()}: " . ($respon->json('error') ?? "HTTP {$respon->status()}"));
            }

            return (string) $respon->json('token');
        });
    }

    /** GET ber-Bearer; token kedaluwarsa (401) dicoba ulang sekali dengan token baru. */
    public function get(string $path, array $query = []): array
    {
        $url = $this->alamat() . '/' . ltrim($path, '/');
        foreach ([false, true] as $tokenSegar) {
            $respon = Http::acceptJson()->timeout(120)->withToken($this->token($tokenSegar))->get($url, $query);
            if ($respon->status() === 401 && !$tokenSegar) {
                continue;
            }
            if (!$respon->ok()) {
                throw new RuntimeException("API {$this->label()} {$path}: " . ($respon->json('error') ?? "HTTP {$respon->status()}"));
            }

            return (array) $respon->json();
        }
        throw new RuntimeException("API {$this->label()} {$path}: token ditolak.");
    }

    /**
     * Katalog cabang jurnal + PEMERIKSAAN SISTEM: SIKLIK mengirim sumber_sistem="siklik"; SIRUS tidak mengirimnya
     * (dianggap "sirus"). Bila sistem yang menjawab bukan sumber yang diminta (mis. URL SIKLIK salah mengarah ke SIRUS),
     * DITOLAK — jurnal RS tidak boleh masuk ke buku Klinik atau sebaliknya.
     * @return array<int, array{no: int, kunci: string, sumber: ?string, label: ?string}>
     */
    public function cabang(): array
    {
        $data = $this->get('cabang');
        $sistem = strtolower(trim((string) ($data['sumber_sistem'] ?? 'sirus')));
        if ($sistem !== $this->sumber) {
            throw new RuntimeException("API di {$this->alamat()} menjawab sebagai sistem '{$sistem}', bukan '{$this->sumber}' — periksa URL sumber {$this->label()} di .env.");
        }

        return array_values((array) ($data['cabang'] ?? []));
    }

    /**
     * Uji sambungan: login, katalog cabang jurnal (+ sistem yang menjawab), bagan akun.
     * @return array<int, array{judul: string, lulus: bool, keterangan: string}>
     */
    public function ujiSambungan(): array
    {
        $hasilList = [];
        if (!$this->aktif()) {
            return [['judul' => 'Pengaturan .env', 'lulus' => false, 'keterangan' => "URL / user API {$this->label()} belum diisi."]];
        }
        $hasilList[] = ['judul' => 'Pengaturan .env', 'lulus' => true, 'keterangan' => 'Alamat ' . $this->alamat() . ', akun ' . $this->konfigurasi('user') . '.'];

        try {
            $this->token(true);
            $hasilList[] = ['judul' => 'Login API (token JWT)', 'lulus' => true, 'keterangan' => 'Token diterima.'];
        } catch (\Throwable $exception) {
            $hasilList[] = ['judul' => 'Login API (token JWT)', 'lulus' => false, 'keterangan' => $exception->getMessage()];
            return $hasilList;
        }

        try {
            $jumlah = count($this->cabang());
            $hasilList[] = ['judul' => 'Katalog cabang jurnal', 'lulus' => $jumlah > 0, 'keterangan' => number_format($jumlah, 0, ',', '.') . " baris terbaca (sistem {$this->sumber})."];
        } catch (\Throwable $exception) {
            $hasilList[] = ['judul' => 'Katalog cabang jurnal', 'lulus' => false, 'keterangan' => $exception->getMessage()];
        }
        try {
            $jumlah = count($this->get('akun')['akun'] ?? []);
            $hasilList[] = ['judul' => 'Bagan akun', 'lulus' => $jumlah > 0, 'keterangan' => number_format($jumlah, 0, ',', '.') . ' baris terbaca.'];
        } catch (\Throwable $exception) {
            $hasilList[] = ['judul' => 'Bagan akun', 'lulus' => false, 'keterangan' => $exception->getMessage()];
        }

        return $hasilList;
    }
}
