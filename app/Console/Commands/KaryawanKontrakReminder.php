<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\FonnteService;
use Illuminate\Console\Command;

class KaryawanKontrakReminder extends Command
{
    protected $signature = 'karyawan:kontrak-reminder
        {--days=30 : Ambang sisa hari kontrak yang diingatkan}
        {--target= : Nomor/grup WA tujuan (default: config fonnte.hris_group_id)}
        {--dry-run : Tampilkan pesan tanpa mengirim}';

    protected $description = 'Ingatkan kontrak karyawan (PKWT) yang akan berakhir via WhatsApp';

    public function handle(FonnteService $fonnte): int
    {
        $days = max(1, (int) $this->option('days'));

        $rows = User::where('status_karyawan', 'kontrak')
            ->whereNotNull('kontrak_selesai')
            ->whereDate('kontrak_selesai', '<=', now()->addDays($days)->toDateString())
            ->orderBy('kontrak_selesai')
            ->get(['id', 'name', 'jabatan', 'kontrak_selesai']);

        $lines = ['*Kontrak Berakhir ≤ '.$days.' Hari*'];
        if ($rows->isEmpty()) {
            $lines[] = '✅ Tidak ada kontrak yang mendekati akhir.';
        } else {
            foreach ($rows as $i => $u) {
                $sisa = (int) now()->startOfDay()->diffInDays($u->kontrak_selesai->startOfDay(), false);
                $label = $sisa < 0 ? 'LEWAT '.abs($sisa).' hari' : $sisa.' hari lagi';
                $lines[] = ($i + 1).'. '.$u->name.($u->jabatan ? ' — '.$u->jabatan : '')
                    .' ('.$u->kontrak_selesai->format('d/m/Y').', '.$label.')';
            }
        }
        $message = implode("\n", $lines);

        if ($this->option('dry-run')) {
            $this->line($message);

            return self::SUCCESS;
        }

        $target = $this->option('target') ?: config('fonnte.hris_group_id');
        if (empty($target)) {
            $this->error('Target WA kosong. Isi --target=... atau config fonnte.hris_group_id.');

            return self::FAILURE;
        }

        try {
            $result = $fonnte->send($target, $message);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Terkirim ('.$rows->count().' kontrak, request id: '.($result['requestid'] ?? '-').').');

        return self::SUCCESS;
    }
}
