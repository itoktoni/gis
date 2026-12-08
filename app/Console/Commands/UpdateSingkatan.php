<?php

namespace App\Console\Commands;

use App\Models\Kebun;
use App\Models\Pt;
use Illuminate\Console\Command;

class UpdateSingkatan extends Command
{
    protected $signature = 'kebun:singkatan {--dry-run : tampilkan rencana tanpa menyimpan}';

    protected $description = 'Tambah ( SINGKATAN ) + kembalikan PT + rapikan spasi kurung di nama PT & kebun';

    public function handle(): int
    {
        $norm = fn ($s) => strtolower((string) preg_replace('/[^a-z]/i', '', iconv('UTF-8', 'ASCII//TRANSLIT', $s)));
        $map = [
            'ptsawitsumbermassarana' => ['SSMS', 'CBI'],
            'ptmitramendawaisejati' => ['MMS', null],
            'ptkalimantansawitabadi' => ['KSA', null],
            'ptsuryasawitsejati' => ['SSS', null],
            'ptgunungsejahteraibupertiwi' => ['GSIP', 'AALI'],
            'ptagromenararachmat' => ['AMR', 'AALI'],
            'ptkalimantansawitkusuma' => ['KSK', null],
            'ptagrokaryaprimalestari' => ['AKPL', null],
            'ptmitrakaryaagroindo' => ['MKA', null],
            'ptgawibahandepsawitmekar' => ['GBSM', null],
            'ptkerrysawitindonesia' => ['KSI', null],
            'ptsawitmasnugrahaperdana' => ['SNP', null],
            'ptrimbaharapansakti' => ['RHS', null],
            'ptsuryaindahnusantarapagi' => ['SINP', null],
            'ptagroindomas' => ['AI', null],
            'ptmustikasembuluh' => ['MS', null],
            'ptaditunggalmahajaya' => ['ATM', 'SMART'],
            'ptbinasawitabadipratama' => ['BSAP', null],
            'ptsolonokladangmas' => ['SLM', null],
        ];
        $dry = (bool) $this->option('dry-run');
        $ptN = 0;

        foreach (Pt::get() as $p) {            $orig = $p->pt_nama;
            $new = $this->fix($orig, $norm, $map);
            $grup = $this->grup($orig, $norm, $map);
            if ($grup && empty($p->pt_keterangan)) {
                $p->pt_keterangan = 'Grup '.$grup;
            }
            if ($new !== $orig) {
                $p->pt_nama = $new;
            }
            if ($p->isDirty()) {
                $this->line('PT '.$p->pt_id.': '.$new);
                if (! $dry) {
                    $p->save();
                }
                $ptN++;
            }
        }

        $kebN = 0;
        foreach (Kebun::get() as $k) {
            $new = $this->fix($k->kebun_nama, $norm, $map);
            if ($new !== $k->kebun_nama) {
                $this->line('KEBUN '.$k->kebun_id.': '.$new);
                if (! $dry) {
                    $k->kebun_nama = $new;
                    $k->save();
                }
                $kebN++;
            }
        }

        $this->info('PT: '.$ptN.', Kebun: '.$kebN.($dry ? ' (dry-run)' : ' tersimpan'));

        return self::SUCCESS;
    }

    /** Kembalikan "PT", tambah ( ABBR ), rapikan spasi kurung. Idempoten. */
    private function fix(string $v, callable $norm, array $map): string
    {
        $v = trim($v);
        // 1. kembalikan PT yang hilang
        if (preg_match('/^eks\s+(Koperasi|KUD|Poktan)\b/i', $v)) {
            $v = (string) preg_replace_callback('/\(\s*(MIK|FLTI|SKM|KSK)\s*\)\s*$/', fn ($m) => '( PT '.$m[1].' )', $v);
        } elseif (preg_match('/^eks\s+/i', $v)) {
            if (! preg_match('/^eks\s+PT\b/i', $v)) {
                $v = (string) preg_replace('/^eks\s+/i', 'eks PT ', $v);
            }
        } elseif (! preg_match('/^(PT|Koperasi|KUD|Poktan)\b/i', $v)) {
            $v = 'PT '.$v;
        }
        // 2. tambah singkatan bila cocok & belum ada kurung akhir
        if (! preg_match('/\)\s*$/', $v)) {
            $n = $norm($v);
            foreach ($map as $key => [$abbr]) {
                if (str_contains($n, $key)) {
                    $v .= ' ('.$abbr.')';
                    break;
                }
            }
        }
        // 3. rapikan "(X)" -> "( X )"
        $v = (string) preg_replace_callback('/\(\s*(.+?)\s*\)\s*$/', fn ($m) => '( '.$m[1].' )', $v);

        return $v;
    }

    private function grup(string $v, callable $norm, array $map): ?string
    {
        $n = $norm($v);
        foreach ($map as $key => [, $grup]) {
            if ($grup && str_contains($n, $key)) {
                return $grup;
            }
        }

        return null;
    }
}
