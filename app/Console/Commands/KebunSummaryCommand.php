<?php

namespace App\Console\Commands;

use App\Services\KebunSummaryService;
use Illuminate\Console\Command;

/**
 * Buat ringkasan AI per kebun dan simpan ke kebun_summary.
 * Bisa dijalankan terjadwal (scheduler) untuk background:
 *   $schedule->command('kebun:summary --all')->dailyAt('05:00');
 */
class KebunSummaryCommand extends Command
{
    protected $signature = 'kebun:summary {kebun? : ID kebun} {--all : semua kebun} {--limit=200 : batas jumlah kebun}';

    protected $description = 'Buat Summary AI kebun (termasuk isi PDF) dan simpan ke database';

    public function handle(KebunSummaryService $service): int
    {
        $ids = [];
        if ($this->option('all')) {
            $ids = \App\Models\Kebun::orderBy('kebun_id')->limit((int) $this->option('limit'))->pluck('kebun_id')->all();
        } elseif ($this->argument('kebun')) {
            $ids = [(int) $this->argument('kebun')];
        } else {
            $this->error('Isi ID kebun atau pakai --all.');

            return self::FAILURE;
        }

        foreach ($ids as $id) {
            try {
                $s = $service->generate($id);
                $this->info("kebun {$id}: summary #{$s->id} tersimpan (".mb_strlen($s->summary)." karakter).");
            } catch (\Throwable $e) {
                $this->error("kebun {$id} gagal: ".$e->getMessage());
            }
        }

        return self::SUCCESS;
    }
}
