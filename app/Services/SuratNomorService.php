<?php

namespace App\Services;

use App\Models\Surat;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SuratNomorService
{
    private const ROMAWI = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    public function placeholders(?string $body): array
    {
        if (blank($body)) {
            return [];
        }

        preg_match_all('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', $body, $m);

        return array_values(array_unique($m[1] ?? []));
    }

    public function render(?string $body, array $data = []): string
    {
        $out = (string) $body;
        foreach ($data as $key => $value) {
            $out = str_replace(['{{'.$key.'}}', '{{ '.$key.' }}'], (string) ($value ?? ''), $out);
        }

        return $out;
    }

    public function nextUrut(string $kodeJenis, string $kodeDivisi, string $tanggal): int
    {
        $tahun = Carbon::parse($tanggal)->format('Y');

        $max = Surat::where('surat_urut', '>', 0)
            ->where('surat_kode_jenis', $kodeJenis)
            ->whereYear('surat_tanggal', $tahun)
            ->whereHas('hasDivisi', fn ($q) => $q->where('divisi_kode', $kodeDivisi))
            ->max('surat_urut');

        return ((int) $max) + 1;
    }

    /**
     * Ambil base sequence dari surat terdekat SEBELUM tanggal yang dipilih.
     * Mendukung backdate: surat backdate mengacu ke surat terdekat sebelum
     * tanggalnya, bukan ke nomor terakhir secara global.
     * Return: ['base' => int, 'ref' => ?Surat]
     */
    public function nearestBase(string $tanggal): array
    {
        $date = Carbon::parse($tanggal)->toDateString();

        $ref = Surat::whereDate('surat_tanggal', '<=', $date)
            ->orderByDesc('surat_tanggal')
            ->orderByDesc('surat_id')
            ->first();

        if (! $ref) {
            // Belum ada surat sebelum tanggal itu: pakai surat terdekat global.
            $ref = Surat::orderByDesc('surat_tanggal')->orderByDesc('surat_id')->first();
        }

        $base = 0;
        if ($ref) {
            if ($ref->surat_kode_jenis === 'SPPD') {
                $data = is_array($ref->surat_data) ? $ref->surat_data : [];
                $base = (int) ($data['nomor_base'] ?? 0);
                if ($base <= 0) {
                    $base = $this->parseBase((string) $ref->surat_nomor);
                }
            } else {
                $base = (int) $ref->surat_urut > 0
                    ? (int) $ref->surat_urut
                    : $this->parseBase((string) $ref->surat_nomor);
            }
        }

        return ['base' => $base, 'ref' => $ref];
    }

    /** Ambil angka depan nomor surat: "292-1/AST/..." -> 292, "001/9CRO/..." -> 1. */
    private function parseBase(string $nomor): int
    {
        if (preg_match('/^(\d+)(?:-\d+)?\//', trim($nomor), $m)) {
            return (int) $m[1];
        }
        if (preg_match('/^(\d+)/', trim($nomor), $m)) {
            return (int) $m[1];
        }

        return 0;
    }

    /**
     * Urai nomor SPPD lama "292-1/AST/..." -> ['base' => 292, 'n' => 1],
     * atau format baru "X5GR1012/SPPD/9CRO/APN/XII/2026"
     * -> ['base' => 'X5GR1012', 'n' => null].
     * null bila bukan format SPPD.
     */
    public function parseNomor(?string $nomor): ?array
    {
        $nomor = trim((string) $nomor);
        if (preg_match('/^(\d+)-(\d+)\//', $nomor, $m)) {
            return ['base' => (int) $m[1], 'n' => (int) $m[2]];
        }
        // Format baru: {acak}{ddmm}/SPPD/... (acak 4 char + 4-8 digit tanggal, tanpa strip)
        // + kompatibel mundur dengan format lama ber-strip.
        if (preg_match('/^([A-Z0-9]{4}\d{4,8}|\d{4,8}-[A-Z0-9]{4})\/SPPD\//i', $nomor, $m)) {
            return ['base' => strtoupper($m[1]), 'n' => null];
        }

        return null;
    }

    /** Susun nomor SPPD dari komponennya. Tengah dikunci: /SPPD/9CRO/APN/XII/{tahun}. */
    public function buildNomor(int|string $base, ?int $n, string $kodeDivisi, string $tanggal): string
    {
        $date = Carbon::parse($tanggal);

        // Format baru: base "XXXXddmm" (atau lama "ddmm-XXXX"/"ddmmyyyy-XXXX") -> langsung rangkai lengkap.
        if (is_string($base) && preg_match('/^([A-Z0-9]{4}\d{4,8}|\d{4,8}-[A-Z0-9]{4})$/i', trim($base))) {
            return sprintf(
                '%s/SPPD/9CRO/APN/XII/%s',
                strtoupper(trim($base)),
                $date->format('Y')
            );
        }

        return sprintf(
            '%d-%d/%s/SPPD/APN/%s/%s',
            (int) $base, (int) $n, ($kodeDivisi ?: 'UMUM'),
            self::ROMAWI[(int) $date->format('n')],
            $date->format('Y')
        );
    }

    /** true bila nomor sudah dipakai surat lain (abaikan id tertentu saat update). */
    public function nomorExists(string $nomor, $ignoreId = null): bool
    {
        return Surat::where('surat_nomor', $nomor)
            ->when($ignoreId, fn ($q) => $q->where('surat_id', '!=', $ignoreId))
            ->exists();
    }

    /**
     * Nomor SPPD (tengah dikunci): {4 kode acak}{ddmm}/SPPD/9CRO/APN/XII/{tahun}
     * Contoh: X5GR1012/SPPD/9CRO/APN/XII/2026
     * Hanya kode awal (acak + ddmm) dan tahun belakang yang berubah.
     */
    public function generateSppd(?string $kodeDivisi, string $tanggal): array
    {
        $date = Carbon::parse($tanggal);

        return DB::transaction(function () use ($date) {
            $prefix = $date->format('dm');
            $guard = 0;
            do {
                $base = $this->randomSuffix().$prefix;
                $nomor = sprintf(
                    '%s/SPPD/9CRO/APN/XII/%s',
                    $base,
                    $date->format('Y')
                );
                $guard++;
            } while ($this->nomorExists($nomor) && $guard < 100);

            $n = Surat::where('surat_kode_jenis', 'SPPD')
                ->whereYear('surat_tanggal', $date->format('Y'))
                ->count() + 1;

            return ['nomor' => $nomor, 'urut' => $n, 'base' => $base, 'n' => $n, 'ref' => null];
        });
    }

    /** 4 karakter acak huruf + angka (pakai helper Global: unicString/unicNumber). */
    private function randomSuffix(int $length = 4): string
    {
        $letters = unicString($length);
        $digits = (string) unicNumber($length);
        $mixed = str_shuffle($letters.$digits);

        return strtoupper(substr($mixed, 0, $length));
    }

    public function generate(string $jenis, ?string $kodeTemplate, ?string $kodeDivisi, string $tanggal): array
    {
        $kodeJenis = $jenis === 'MASUK' ? 'SM' : ($kodeTemplate ?: 'SK');
        $kodeDivisi = $kodeDivisi ?: 'UMUM';
        $date = Carbon::parse($tanggal);

        return DB::transaction(function () use ($kodeJenis, $kodeDivisi, $date) {
            $urut = $this->nextUrut($kodeJenis, $kodeDivisi, $date->toDateString());
            $nomor = sprintf('%03d', $urut).'/'.$kodeJenis.'/'.$kodeDivisi.'/'.self::ROMAWI[(int) $date->format('n')].'/'.$date->format('Y');

            return ['nomor' => $nomor, 'urut' => $urut];
        });
    }
}
