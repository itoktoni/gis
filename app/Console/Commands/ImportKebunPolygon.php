<?php

namespace App\Console\Commands;

use App\Models\Kebun;
use App\Services\UtmConverter;
use Illuminate\Console\Command;

class ImportKebunPolygon extends Command
{
    protected $signature = 'kebun:import-polygon
        {--file= : Nama file geojson di docs/map/all (contoh: PT_Agro_Indomas_Kalteng.geojson) atau path lengkap; kosong = semua file}
        {--match= : Filter nama kebun (opsional, cocok sebagian case-insensitive)}
        {--dry-run : Tampilkan kecocokan tanpa menyimpan}';

    protected $description = 'Import polygon GeoJSON (UTM/latlng) dari docs/map/all ke kebun yang namanya cocok';

    public function handle(): int
    {
        $dir = base_path('docs/map/all');
        $opt = (string) ($this->option('file') ?: '');
        $files = $opt !== ''
            ? [(str_contains($opt, DIRECTORY_SEPARATOR) ? $opt : $dir.DIRECTORY_SEPARATOR.$opt)]
            : glob($dir.DIRECTORY_SEPARATOR.'*.geojson');

        $kebuns = Kebun::orderBy('kebun_nama')->get(['kebun_id', 'kebun_nama']);
        if ($kebuns->isEmpty()) {
            $this->error('Tabel kebun kosong.');

            return self::FAILURE;
        }

        $norm = fn ($s) => strtolower(preg_replace('/[^a-z0-9]+/', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string) $s)));

        $updated = 0;
        $skipped = 0;
        foreach ($files as $file) {
            if (! is_file($file)) {
                $this->warn('File tidak ada: '.$file);
                $skipped++;

                continue;
            }
            $raw = file_get_contents($file);
            $gj = json_decode($raw, true);
            if (! is_array($gj)) {
                $this->warn('Bukan JSON valid: '.basename($file));
                $skipped++;

                continue;
            }

            // Kandidat nama: NAMA_TANAM / NAMA_SH / PERUSAHAAN (fitur pertama yg terisi) + nama file.
            $candidate = basename($file, '.geojson');
            foreach ($gj['features'] ?? [] as $feat) {
                $p = $feat['properties'] ?? [];
                foreach (['NAMA_TANAM', 'NAMA_SH', 'PERUSAHAAN'] as $k) {
                    if (! empty($p[$k]) && trim((string) $p[$k], " -") !== '') {
                        $candidate = trim($p[$k]);
                        break 2;
                    }
                }
            }

            $best = null;
            $bestScore = 0;
            foreach ($kebuns as $k) {
                $a = $norm($candidate);
                $b = $norm($k->kebun_nama);
                if ($a === '' || $b === '') {
                    continue;
                }
                // Skor: mengandung penuh = kuat; selain itu kemiripan similar_text.
                if (str_contains($b, $a) || str_contains($a, $b)) {
                    $score = 100 + min(strlen($a), strlen($b));
                } else {
                    similar_text($a, $b, $pct);
                    $score = $pct;
                }
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $best = $k;
                }
            }

            $filter = (string) ($this->option('match') ?: '');
            if ($filter !== '' && $best && stripos($best->kebun_nama, $filter) === false) {
                $best = null;
            }

            $features = count($gj['features'] ?? []);
            if (! $best || $bestScore < 60) {
                $this->line('[SKIP] '.basename($file)." ({$features} fitur, nama: {$candidate}) — tidak ada kebun cocok (skor: ".round($bestScore, 1).')');
                $skipped++;

                continue;
            }

            $polygon = UtmConverter::normalizePolygon($raw, 400000);
            if ($polygon === null) {
                $this->warn('[GAGAL] '.basename($file).' → kebun #'.$best->kebun_id.' '.$best->kebun_nama.' — polygon tidak dikenali.');
                $skipped++;

                continue;
            }
            $centroid = UtmConverter::centroidOfPolygon($polygon);

            $this->line('[COCOK] '.basename($file)." ({$features} fitur) → #{$best->kebun_id} {$best->kebun_nama} (skor: ".round($bestScore, 1).', '.strlen($polygon).' char)');

            if ($this->option('dry-run')) {
                continue;
            }

            $best->update([
                'kebun_polygon' => $polygon,
                'kebun_lat' => $centroid ? round($centroid[0], 6) : $best->kebun_lat,
                'kebun_lng' => $centroid ? round($centroid[1], 6) : $best->kebun_lng,
            ]);
            $updated++;
        }

        $this->info("Selesai: {$updated} kebun diupdate, {$skipped} file dilewati.");

        return self::SUCCESS;
    }
}
