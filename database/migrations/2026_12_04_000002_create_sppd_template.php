<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('surat_template')->where('surat_template_kode', 'SPPD')->exists()) {
            return;
        }

        $isi = <<<'HTML'
<p style="text-align:center"><strong>SURAT PERINTAH PERJALANAN DINAS</strong><br>Nomor: {{nomor}}</p>
<p>Yang bertanda tangan di bawah ini:</p>
<table>
<tr><td>Nama</td><td>:</td><td>{{penandatangan}}</td></tr>
<tr><td>Jabatan</td><td>:</td><td>{{jabatan_penandatangan}}</td></tr>
</table>
<p style="text-align:center"><strong>MEMERINTAHKAN</strong></p>
<p>Kepada:</p>
{{pegawai_rows}}
<table>
<tr><td>Maksud &amp; Tujuan</td><td>:</td><td>{{maksud}}</td></tr>
<tr><td>Tempat Tujuan</td><td>:</td><td>{{tempat_tujuan}}</td></tr>
<tr><td>Tanggal Berangkat</td><td>:</td><td>{{tgl_berangkat}}</td></tr>
<tr><td>Tanggal Kembali</td><td>:</td><td>{{tgl_kembali}}</td></tr>
<tr><td>Lama Perjalanan</td><td>:</td><td>{{lama}} Hari</td></tr>
</table>
<p>Demikian surat perintah perjalanan dinas ini dibuat untuk dilaksanakan dengan penuh tanggung jawab.</p>
<table>
<tr><td>Dikeluarkan di</td><td>:</td><td>{{tempat}}</td></tr>
<tr><td>Pada tanggal</td><td>:</td><td>{{tanggal_surat}}</td></tr>
</table>
<p style="text-align:right">{{jabatan_penandatangan}},<br><br><br><br><br><strong><u>{{penandatangan}}</u></strong></p>
HTML;

        DB::table('surat_template')->insert([
            'surat_template_kode' => 'SPPD',
            'surat_template_nama' => 'Surat Perintah Perjalanan Dinas',
            'surat_template_isi' => $isi,
            'surat_template_keterangan' => 'Format nomor: {base}-{n}/{kode divisi}/SPPD/APN/{bulan romawi}/{tahun}. Base = nomor urut surat terdekat sebelum tanggal surat (mendukung backdate).',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('surat_template')->where('surat_template_kode', 'SPPD')->delete();
    }
};
