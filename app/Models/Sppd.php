<?php

namespace App\Models;

use Carbon\Carbon;

class Sppd extends BaseModel
{
    protected $table = 'sppd';

    protected $primaryKey = 'sppd_id';

    protected $fillable = [
        'sppd_id_surat',
        'sppd_id_divisi',
        'sppd_nomor',
        'sppd_tanggal',
        'sppd_tgl_berangkat',
        'sppd_tgl_kembali',
        'sppd_lama_hari',
        'sppd_maksud',
        'sppd_tempat_tujuan',
        'sppd_pejabat',
        'sppd_penandatangan',
        'sppd_jabatan_ttd',
        'sppd_tempat_keluar',
        'sppd_keterangan',
        'sppd_tarif_harian',
        'sppd_revisi_no',
        'sppd_status',
    ];

    public static $filterColumns = [
        'sppd_nomor' => 'Nomor',
        'sppd_status' => 'Status',
        'sppd_tanggal' => 'Tanggal',
    ];

    public static $sortColumns = [
        'sppd_nomor',
        'sppd_tanggal',
        'sppd_tgl_berangkat',
        'sppd_tempat_tujuan',
        'sppd_status',
    ];

    protected function casts(): array
    {
        return [
            'sppd_tanggal' => 'date',
            'sppd_tgl_berangkat' => 'date',
            'sppd_tgl_kembali' => 'date',
        ];
    }

    public static function field_name(): string
    {
        return 'sppd_nomor';
    }

    public function rules(): array
    {
        return [
            'sppd_id_surat' => 'nullable|exists:surat,surat_id',
            'sppd_id_divisi' => 'nullable|exists:divisi,divisi_id',
            'sppd_nomor' => 'required|string|max:255',
            'sppd_tanggal' => 'required|date',
            'sppd_tgl_berangkat' => 'required|date',
            'sppd_tgl_kembali' => 'required|date|after_or_equal:sppd_tgl_berangkat',
            'sppd_lama_hari' => 'nullable|integer|min:1',
            'sppd_maksud' => 'required|string|max:10000',
            'sppd_tempat_tujuan' => 'required|string|max:255',
            'sppd_pejabat' => 'nullable|string|max:255',
            'sppd_penandatangan' => 'nullable|string|max:255',
            'sppd_jabatan_ttd' => 'nullable|string|max:255',
            'sppd_tempat_keluar' => 'nullable|string|max:100',
            'sppd_keterangan' => 'nullable|string|max:5000',
            'sppd_tarif_harian' => 'required|integer|min:0',
            'sppd_revisi_no' => 'nullable|integer|min:0',
            'sppd_status' => 'nullable|string|max:20',
        ];
    }

    public function hasPeserta()
    {
        return $this->hasMany(SppdPeserta::class, 'sppd_peserta_id_sppd', 'sppd_id');
    }

    public function hasDivisi()
    {
        return $this->belongsTo(Divisi::class, 'sppd_id_divisi', 'divisi_id');
    }

    public function hasSurat()
    {
        return $this->belongsTo(Surat::class, 'sppd_id_surat', 'surat_id');
    }

    public function getNomorRevisiAttribute(): string
    {
        return ((int) $this->sppd_revisi_no > 0 ? $this->sppd_nomor.'/R'.$this->sppd_revisi_no : $this->sppd_nomor);
    }

    public static function hitungHari(string $mulai, string $selesai): int
    {
        return (int) Carbon::parse($mulai)->diffInDays(Carbon::parse($selesai)) + 1;
    }
}
