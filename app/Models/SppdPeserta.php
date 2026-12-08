<?php

namespace App\Models;

use Carbon\Carbon;

class SppdPeserta extends BaseModel
{
    protected $table = 'sppd_peserta';

    protected $primaryKey = 'sppd_peserta_id';

    protected $fillable = [
        'sppd_peserta_id_sppd',
        'sppd_peserta_id_user',
        'sppd_peserta_suffix',
        'sppd_peserta_tgl_berangkat',
        'sppd_peserta_tgl_kembali',
        'sppd_peserta_aktual_berangkat',
        'sppd_peserta_aktual_kembali',
        'sppd_peserta_hasil',
        'sppd_peserta_action_plan',
        'sppd_peserta_foto',
        'sppd_peserta_tarif_harian',
        'sppd_peserta_uang_harian',
        'sppd_peserta_uang_makan',
        'sppd_peserta_uang_penginapan',
        'sppd_peserta_biaya',
        'sppd_peserta_status',
        'sppd_peserta_catatan',
        'sppd_peserta_bukti',
        'sppd_peserta_dibayar_at',
    ];

    public static $filterColumns = [
        'sppd_peserta_status' => 'Status',
    ];

    public static $sortColumns = [
        'sppd_peserta_suffix',
        'sppd_peserta_tgl_berangkat',
        'sppd_peserta_status',
    ];

    protected function casts(): array
    {
        return [
            'sppd_peserta_tgl_berangkat' => 'date',
            'sppd_peserta_tgl_kembali' => 'date',
            'sppd_peserta_aktual_berangkat' => 'date',
            'sppd_peserta_aktual_kembali' => 'date',
            'sppd_peserta_dibayar_at' => 'datetime',
            'sppd_peserta_foto' => 'array',
        ];
    }

    public static function field_name(): string
    {
        return 'sppd_peserta_suffix';
    }

    public function rules(): array
    {
        return [
            'sppd_peserta_id_sppd' => 'required|exists:sppd,sppd_id',
            'sppd_peserta_id_user' => 'required|exists:users,id',
            'sppd_peserta_tgl_berangkat' => 'required|date',
            'sppd_peserta_tgl_kembali' => 'required|date|after_or_equal:sppd_peserta_tgl_berangkat',
        ];
    }

    public function hasSppd()
    {
        return $this->belongsTo(Sppd::class, 'sppd_peserta_id_sppd', 'sppd_id');
    }

    public function hasUser()
    {
        return $this->belongsTo(User::class, 'sppd_peserta_id_user', 'id');
    }

    /** URL publik foto-foto kondisi lapangan. */
    public function getFotoUrlsAttribute(): array
    {
        return collect((array) ($this->sppd_peserta_foto ?? []))
            ->map(fn ($p) => fileUrl($p))
            ->filter()
            ->values()
            ->all();
    }

    /** Tanggal efektif: aktual bila sudah direvisi, sonst rencana. */
    public function tanggalEfektif(): array
    {
        $mulai = $this->sppd_peserta_aktual_berangkat ?? $this->sppd_peserta_tgl_berangkat;
        $selesai = $this->sppd_peserta_aktual_kembali ?? $this->sppd_peserta_tgl_kembali;

        return [$mulai, $selesai];
    }

    public function hariEfektif(): int
    {
        [$mulai, $selesai] = $this->tanggalEfektif();

        return Sppd::hitungHari(Carbon::parse($mulai)->toDateString(), Carbon::parse($selesai)->toDateString());
    }

    public function isRevisi(): bool
    {
        return $this->sppd_peserta_aktual_berangkat
            && $this->sppd_peserta_aktual_berangkat->toDateString()
                !== $this->sppd_peserta_tgl_berangkat->toDateString()
            || $this->sppd_peserta_aktual_kembali
            && $this->sppd_peserta_aktual_kembali->toDateString()
                !== $this->sppd_peserta_tgl_kembali->toDateString();
    }

    public function hitungBiaya(): int
    {
        return $this->hariEfektif() * ((int) $this->sppd_peserta_uang_harian
            + (int) $this->sppd_peserta_uang_makan
            + (int) $this->sppd_peserta_uang_penginapan);
    }

    /** Nomor surat individual: nomor dasar + suffix peserta (A/B/C...). */
    public function getNomorIndividualAttribute(): string
    {
        return ($this->hasSppd?->sppd_nomor ?? '').'-'.$this->sppd_peserta_suffix;
    }

    public function getBuktiUrlAttribute(): string
    {
        return fileUrl($this->sppd_peserta_bukti);
    }
}
