<?php

namespace App\Services;

use App\Models\Kebun;
use App\Models\KebunSummary;
use App\Models\Masalah;
use Illuminate\Support\Facades\Http;
use Smalot\PdfParser\Parser as PdfParser;

/**
 * Merangkum seluruh data satu kebun (laporan + isi file PDF pendukung)
 * lalu menyimpan hasilnya ke tabel kebun_summary.
 */
class KebunSummaryService
{
    public const MAX_PDF_CHARS = 12000;

    public function generate(int $kebunId, ?int $userId = null): KebunSummary
    {
        $kebun = Kebun::findOrFail($kebunId);
        $masalah = Masalah::where('masalah_id_kebun', $kebunId)
            ->orderByDesc('masalah_tanggal')->orderByDesc('masalah_id')->get();

        $pdfText = $this->extractPdfText($masalah);
        $total = $masalah->count();
        $open = $masalah->where('masalah_status', 'open')->count();
        $proses = $masalah->where('masalah_status', 'proses')->count();
        $selesai = $masalah->where('masalah_status', 'selesai')->count();
        $links = [];
        $lampiranFile = 0;
        $lampiranTeks = $pdfText === '' ? 0 : substr_count($pdfText, '[Lampiran ');
        foreach ($masalah as $m) {
            $lampiranFile += count($m->dokumenList()) + ($m->masalah_file ? 1 : 0);
            foreach ($m->linkList() as $lk) $links[] = $lk;
        }
        $links = array_values(array_unique($links));

        if ($total === 0) {
            $text = 'Belum ada permasalahan tercatat untuk '.$kebun->kebun_nama.'.';
        } else {
            $text = $this->aiSummarize($kebun->kebun_id, $kebun->kebun_nama, $masalah, $total, $open, $proses, $selesai, $pdfText, $links, $lampiranFile, $lampiranTeks);
        }

        return KebunSummary::create([
            'kebun_id' => $kebunId,
            'summary' => $text,
            'meta' => [
                'total' => $total, 'open' => $open, 'proses' => $proses, 'selesai' => $selesai,
                'sumber_pdf' => $lampiranTeks, 'lampiran_file' => $lampiranFile,
                'tautan' => $links,
                'generated_at' => now()->toDateTimeString(),
            ],
            'created_by' => $userId,
        ]);
    }

    public function latest(int $kebunId): ?KebunSummary
    {
        return KebunSummary::where('kebun_id', $kebunId)->latest('id')->first();
    }

    /** Ambil teks dari semua lampiran PDF laporan kebun ini. */
    public function extractPdfText($masalah): string
    {
        $out = '';
        $parser = new PdfParser;
        foreach ($masalah as $i => $m) {
            foreach ($m->dokumenList() as $p) {
                if (strtolower(pathinfo($p, PATHINFO_EXTENSION)) !== 'pdf') continue;
                $full = storage_path('app/public/'.$p);
                if (! is_file($full)) continue;
                try {
                    $t = trim($parser->parseFile($full)->getText());
                    if ($t !== '') {
                        $out .= "\n[Lampiran ".($i + 1).' '.basename($p)."]\n".mb_substr($t, 0, 4000)."\n";
                    }
                } catch (\Throwable) {
                    continue;
                }
                if (mb_strlen($out) >= self::MAX_PDF_CHARS) break 2;
            }
        }

        return mb_substr($out, 0, self::MAX_PDF_CHARS);
    }

    private function aiSummarize(int $kebunId, string $nama, $masalah, int $total, int $open, int $proses, int $selesai, string $pdfText, array $links = [], int $lampiranFile = 0, int $lampiranTeks = 0): string
    {
        $scanNote = '';
        if ($lampiranFile > $lampiranTeks) {
            $scanNote = ' Catatan: ada '.($lampiranFile - $lampiranTeks).' lampiran hasil scan/foto yang tidak bisa dibaca teksnya — sebutkan sebagai rujukan manual bila relevan.';
        }
        $lines = $masalah->take(50)->map(fn (Masalah $m) => '- '.$m->masalah_tanggal?->format('d/m/Y').': '.$m->masalah_permasalahan.' ['.$m->masalah_status.']'.($m->masalah_rtl ? ' RTL: '.$m->masalah_rtl : ''))->implode("\n");
        $prompt = 'Buatkan ringkasan eksekutif berbahasa Indonesia untuk kebun '.$nama.'.'
            .' JANGAN sertakan bagian Statistik laporan, Lampiran, dan Pola berulang — langsung ke Kasus paling mendesak dan Rekomendasi RTL yang actionable.'
            .' Tulis Rekomendasi RTL sebagai daftar bernomor (bukan tabel), tiap item berisi tindakan + PIC/output + prioritas (P1/P2/P3).'
            .' Sebutkan kasus paling mendesak dan rekomendasi RTL.'.$scanNote
            ."\nRiwayat laporan (terbaru dulu):\n".$lines;
        if ($pdfText !== '') {
            $prompt .= "\n\nIsi lampiran pendukung (kutipan, jadikan bagian analisis bila relevan):\n".$pdfText;
        }
        if (! empty($links)) {
            $prompt .= "\n\nTautan dokumen pendukung (softcopy di luar sistem, jadikan rujukan bila relevan):\n- ".implode("\n- ", array_slice($links, 0, 20));
        }

        $apiKey = (string) config('services.openai.api_key', '');
        if ($apiKey === '') {
            return $this->localSummary($nama, $masalah, $total, $open, $proses, $selesai, $links, $lampiranFile);
        }

        try {
            $baseUrl = rtrim((string) config('services.openai.base_url', 'https://api.openai.com'), '/');
            if (! str_ends_with($baseUrl, '/chat/completions')) {
                $baseUrl .= (str_ends_with($baseUrl, '/v1') ? '' : '/v1').'/chat/completions';
            }
            // OpenCode Go mewajibkan x-opencode-session untuk request model teks:
            // pakai ID stabil per kebun agar routing + prompt caching optimal.
            $res = Http::timeout(90)->withToken($apiKey)->acceptJson()
                ->withHeaders([
                    'x-opencode-session' => 'kebun-summary-'.$kebunId,
                    'User-Agent' => 'kalteng2-kebun-summary/1.0',
                ])->post($baseUrl, [
                'model' => (string) config('services.openai.model', 'gpt-4o-mini'),
                'temperature' => 0.3,
                'messages' => [
                    ['role' => 'system', 'content' => 'Kamu asisten perkebunan sawit berbahasa Indonesia. Ringkas jelas dan actionable.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
            ]);
            if ($res->failed()) {
                $err = $res->json('error.message') ?? $res->json('message') ?? mb_substr($res->body(), 0, 300);

                return 'AI gagal (HTTP '.$res->status().'): '.$err;
            }
            $text = trim((string) $res->json('choices.0.message.content', ''));

            return $text !== '' ? $text : 'AI mengembalikan jawaban kosong (HTTP '.$res->status().').';
        } catch (\Throwable $e) {
            return 'Gagal memanggil AI: '.$e->getMessage();
        }
    }

    /**
     * Ringkasan lokal tanpa AI: terstruktur per status, selalu tersedia
     * walau OPENAI_API_KEY belum diisi.
     */
    private function localSummary(string $nama, $masalah, int $total, int $open, int $proses, int $selesai, array $links = [], int $lampiranFile = 0): string
    {
        $label = ['open' => 'Terbuka', 'proses' => 'Diproses', 'selesai' => 'Selesai'];
        $out = 'Ringkasan '.$nama.': total '.$total.' laporan ('.$open.' terbuka, '.$proses.' diproses, '.$selesai.' selesai).';

        $aktif = $masalah->whereIn('masalah_status', ['open', 'proses'])->take(10);
        if ($aktif->isNotEmpty()) {
            $out .= "\n\nPerlu perhatian (".$aktif->count().($total > 10 ? ' terbaru' : '').'):';
            foreach ($aktif as $m) {
                $out .= "\n- [".($label[$m->masalah_status] ?? $m->masalah_status).'] '
                    .$m->masalah_tanggal?->format('d/m/Y').': '.$m->masalah_permasalahan
                    .($m->masalah_rtl ? ' → '.$m->masalah_rtl : '');
            }
        }

        $done = $masalah->where('masalah_status', 'selesai');
        if ($done->isNotEmpty()) {
            $last = $done->first();
            $out .= "\n\nSudah selesai (".$done->count().'), terakhir '.$last->masalah_tanggal?->format('d/m/Y').': '.$last->masalah_permasalahan.'.';
        }

        $bits = [];
        if ($lampiranFile > 0) $bits[] = $lampiranFile.' lampiran file';
        if (! empty($links)) $bits[] = count($links).' tautan dokumen';
        if (! empty($bits)) $out .= "\n\nDokumen pendukung: ".implode(', ', $bits).'.';

        if (($open + $proses) > 0) {
            $out .= "\n\nRekomendasi: prioritaskan ".($open + $proses).' laporan aktif di atas, mulai dari status Terbuka yang belum ada tindak lanjut.';
        }

        return $out;
    }
}
