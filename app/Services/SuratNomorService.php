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
     * Urai nomor SPPD "292-1/AST/..." -> ['base' => 292, 'n' => 1].
     * null bila bukan format SPPD.
     */
    public function parseNomor(?string $nomor): ?array
    {
        if (preg_match('/^(\d+)-(\d+)\//', trim((string) $nomor), $m)) {
            return ['base' => (int) $m[1], 'n' => (int) $m[2]];
        }

        return null;
    }

    /** Susun nomor SPPD dari komponennya. */
    public function buildNomor(int $base, int $n, string $kodeDivisi, string $tanggal): string
    {
        $date = Carbon::parse($tanggal);

        return sprintf(
            '%d-%d/%s/SPPD/APN/%s/%s',
            $base, $n, ($kodeDivisi ?: 'UMUM'),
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
     * Nomor SPPD: {base}-{n}/{kodeDivisi}/SPPD/APN/{romawi}/{tahun}
     * Contoh: 292-1/AST/SPPD/APN/XI/2026
     * - base = nomor urut surat terdekat sebelum tanggal (mendukung backdate)
     * - n = urutan SPPD ke-n pada base yang sama di tahun berjalan
     */
    public function generateSppd(?string $kodeDivisi, string $tanggal): array
    {
        $kodeDivisi = $kodeDivisi ?: 'UMUM';
        $date = Carbon::parse($tanggal);

        return DB::transaction(function () use ($kodeDivisi, $date) {
            ['base' => $base, 'ref' => $ref] = $this->nearestBase($date->toDateString());

            $n = Surat::where('surat_kode_jenis', 'SPPD')
                ->whereYear('surat_tanggal', $date->format('Y'))
                ->where('surat_data->nomor_base', $base)
                ->count() + 1;

            $nomor = $this->buildNomor($base, $n, $kodeDivisi, $date->toDateString());
            // Amankan dari balapan simpan bersamaan: naikkan n sampai bebas.
            $guard = 0;
            while ($this->nomorExists($nomor) && $guard < 50) {
                $n++;
                $nomor = $this->buildNomor($base, $n, $kodeDivisi, $date->toDateString());
                $guard++;
            }

            return ['nomor' => $nomor, 'urut' => $n, 'base' => $base, 'n' => $n, 'ref' => $ref];
        });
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
