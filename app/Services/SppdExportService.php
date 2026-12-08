<?php

namespace App\Services;

use App\Models\Sppd;
use App\Models\SppdPeserta;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

class SppdExportService
{
    public function docxLpj(Sppd $sppd, SppdPeserta $peserta): string
    {
        $sppd->loadMissing(['hasDivisi']);
        $peserta->loadMissing(['hasUser', 'hasSppd']);

        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Times New Roman');
        $phpWord->setDefaultFontSize(12);
        $phpWord->addTableStyle('LPJTable', [
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMargin' => 80,
        ]);

        $section = $phpWord->addSection(['marginTop' => 1440, 'marginBottom' => 1440]);
        $center = ['alignment' => Jc::CENTER];
        $both = ['alignment' => Jc::BOTH];

        $this->addKopHeader($section);
        $this->addKopFooter($section);

        $section->addText('LAPORAN HASIL PERJALANAN DINAS', ['bold' => true, 'size' => 14], $center);
        $section->addText('Nomor : '.$this->tx($sppd->sppd_nomor.'-'.$peserta->sppd_peserta_suffix), null, $center);
        $section->addTextBreak();

        [$mulai, $selesai] = $peserta->tanggalEfektif();
        $fmt = fn ($d) => $d ? \Carbon\Carbon::parse($d)->locale('id')->isoFormat('dddd, D MMMM Y') : '-';

        // Tabel data LPJ (seperti cetakan PDF) — garis terlihat.
        $info = $section->addTable('LPJTable');
        $this->txRow($info, 'Nama', $peserta->hasUser?->name ?? '-');
        $this->txRow($info, 'Tanggal Pelaksanaan', $fmt($mulai).' s/d '.$fmt($selesai).' ('.$peserta->hariEfektif().' hari)');
        $this->htmlRow($info, 'Laporan Hasil', (string) $peserta->sppd_peserta_hasil);
        if ($peserta->sppd_peserta_action_plan) {
            $this->htmlRow($info, 'Action Plan', (string) $peserta->sppd_peserta_action_plan);
        }
        $fotos = array_values(array_filter((array) ($peserta->sppd_peserta_foto ?? [])));
        if ($fotos !== []) {
            $info->addRow();
            $info->addCell(2500)->addText($this->tx('Foto Kondisi Lapangan'), ['bold' => true]);
            $fotoCell = $info->addCell(6500);
            foreach ($fotos as $fp) {
                $file = storage_path('app/public/'.ltrim($fp, '/'));
                if (! is_file($file)) {
                    continue;
                }
                try {
                    $fotoCell->addImage($file, ['width' => 280, 'height' => 210, 'alignment' => Jc::CENTER]);
                } catch (\Throwable) {
                    // Lewati foto yang tidak bisa dibaca PhpWord.
                }
            }
        }
        $section->addTextBreak();

        $section->addText(
            $this->tx(
                'Demikian laporan hasil perjalanan dinas ini saya buat dengan sebenarnya. '
                .'Saya menyatakan bahwa kunjungan ke '.$sppd->sppd_tempat_tujuan.' pada tanggal tersebut di atas '
                .'benar telah dilaksanakan sesuai penugasan dalam SPPD Nomor '
                .$sppd->sppd_nomor.'-'.$peserta->sppd_peserta_suffix.'.'
            ),
            null,
            $both
        );
        $section->addTextBreak(2);

        $table = $section->addTable('LPJTable');
        $table->addRow();
        $kiri = $table->addCell(4500);
        $kiri->addText($this->tx('Mengetahui,'), null, $center);
        $kiri->addText($this->tx('Atasan / Pejabat Pemberi Perintah'), null, $center);
        $kiri->addTextBreak(4);
        $kiri->addText($this->tx('( —————————— )'), null, $center);

        $kanan = $table->addCell(4500);
        $tglKeluar = $selesai ?? $sppd->sppd_tanggal;
        $kanan->addText($this->tx(($sppd->sppd_tempat_keluar ?: 'Pangkalan Bun').', '.($tglKeluar ? formatDate($tglKeluar) : '-')), null, $center);
        $kanan->addText($this->tx('Yang membuat pernyataan'), null, $center);
        $kanan->addTextBreak(4);
        $kanan->addText($this->tx($peserta->hasUser?->name ?? '-'), ['bold' => true], $center);
        $kanan->addText($this->tx($peserta->hasUser?->jabatan ?: 'Pelaksana Perjalanan Dinas'), null, $center);

        $path = tempnam(sys_get_temp_dir(), 'lpj').'.docx';
        $phpWord->save($path, 'Word2007');

        return $path;
    }

    private function txRow($table, string $label, ?string $value): void
    {
        $table->addRow();
        $table->addCell(2500)->addText($this->tx($label), ['bold' => true]);
        $table->addCell(6500)->addText($this->tx($value ?? '-'));
    }

    /** Baris tabel berisi HTML (laporan hasil / action plan). */
    private function htmlRow($table, string $label, string $html): void
    {
        $table->addRow();
        $table->addCell(2500)->addText($this->tx($label), ['bold' => true]);
        $cell = $table->addCell(6500);
        if (trim(strip_tags($html)) === '') {
            $cell->addText('-');

            return;
        }
        try {
            \PhpOffice\PhpWord\Shared\Html::addHtml($cell, $html, false, false);
        } catch (\Throwable) {
            foreach (preg_split('/\r\n|\r|\n/', trim(strip_tags($html))) as $para) {
                $para = trim($para);
                $cell->addText($para === '' ? ' ' : $this->tx($para), null, ['alignment' => Jc::BOTH, 'spaceAfter' => 120]);
            }
        }
    }

    /**
     * Escape teks untuk PhpWord: writer Word2007 versi ini menulis
     * teks mentah ke XML, jadi & < > harus di-escape manual.
     */
    private function tx(?string $s): string
    {
        return htmlspecialchars((string) $s, ENT_XML1 | ENT_COMPAT, 'UTF-8');
    }

    /** Header DOCX: logo kiri + gambar kop kanan (atau nama instansi), garis bawah ganda. */
    private function addKopHeader($section): void
    {
        $kop = \App\Models\WebsiteSetting::report();
        if (isset($kop['show_header']) && empty($kop['show_header'])) {
            return;
        }
        $header = $section->addHeader();
        $left = $this->resolvePublicFile($kop['header_left'] ?? null)
            ?? $this->resolvePublicFile(config('website.logo'));
        $right = $this->resolvePublicFile($kop['header_image'] ?? null);
        if ($left || $right) {
            $t = $header->addTable();
            $t->addRow();
            $c1 = $t->addCell(2200);
            if ($left) {
                try { $c1->addImage($left, $this->imgSize($left, 85) + ['alignment' => Jc::START]); } catch (\Throwable) {}
            }
            $c2 = $t->addCell(6800);
            if ($right) {
                try { $c2->addImage($right, $this->imgSize($right, 400) + ['alignment' => Jc::END]); } catch (\Throwable) {}
            } elseif (! empty($kop['instansi'])) {
                $c2->addText($this->tx(strtoupper($kop['instansi'])), ['bold' => true, 'size' => 15], ['alignment' => Jc::END]);
                if (! empty($kop['kop_alamat'])) {
                    $c2->addText($this->tx($kop['kop_alamat']), ['size' => 10], ['alignment' => Jc::END]);
                }
            }
        }
        // Garis bawah ganda seperti kop PDF — rapat ke isi.
        $header->addText('', null, ['borderBottomSize' => 18, 'borderBottomStyle' => 'double', 'spaceAfter' => 40, 'spaceBefore' => 0]);
    }

    /** Footer DOCX: gambar footer + meta cetak. */
    private function addKopFooter($section): void
    {
        $kop = \App\Models\WebsiteSetting::report();
        if (isset($kop['show_footer']) && empty($kop['show_footer'])) {
            return;
        }
        $footer = $section->addFooter();
        $img = $this->resolvePublicFile($kop['footer_image'] ?? null);
        if ($img) {
            try { $footer->addImage($img, $this->imgSize($img, 580, 45) + ['alignment' => Jc::CENTER]); } catch (\Throwable) {}
        }
    }

    /**
     * Ukuran gambar proporsional (tidak gepeng): lebar target px,
     * tinggi dihitung dari rasio asli. Maks tinggi opsional.
     */
    private function imgSize(string $file, int $width, ?int $maxHeight = null): array
    {
        $size = @getimagesize($file);
        if (! $size || ! $size[0]) {
            return ['width' => $width];
        }
        $h = (int) round($size[1] * $width / $size[0]);
        if ($maxHeight && $h > $maxHeight) {
            $width = (int) round($width * $maxHeight / $h);
            $h = $maxHeight;
        }

        return ['width' => $width, 'height' => $h];
    }

    /** Ubah path config (storage/... atau absolut) menjadi file lokal public. */
    private function resolvePublicFile(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }
        if (preg_match('#^https?://#i', $path)) {
            return null;
        }
        $candidates = [
            public_path(ltrim($path, '/')),
            public_path(ltrim(preg_replace('#^/?storage/#', '', $path), '/')),
            storage_path('app/public/'.ltrim(preg_replace('#^/?storage/#', '', $path), '/')),
        ];
        foreach ($candidates as $f) {
            if (is_file($f)) {
                return $f;
            }
        }

        return null;
    }
}
