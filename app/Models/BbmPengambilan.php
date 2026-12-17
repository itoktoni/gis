<?php

namespace App\Models;

use App\Enums\Bbm\BbmVerifikasiStatusEnum;

class BbmPengambilan extends BaseModel
{
    protected $table = 'bbm_pengambilan';

    protected $primaryKey = 'bbm_pengambilan_id';

    protected $fillable = [
        'bbm_pengambilan_kendaraan_id',
        'bbm_pengambilan_user_id',
        'bbm_pengambilan_tanggal',
        'bbm_pengambilan_liter',
        'bbm_pengambilan_keterangan',
        'bbm_pengambilan_struk',
        'bbm_pengambilan_status',
        'bbm_pengambilan_struk_diterima',
        'bbm_pengambilan_verified_by',
        'bbm_pengambilan_verified_at',
        'bbm_pengambilan_catatan',
        'bbm_pengambilan_bukti_pdf',
        'bbm_pengambilan_signature_id',
        'bbm_pengambilan_qr_signature_id',
    ];

    public static $filterColumns = [
        'bbm_pengambilan_kendaraan_id' => 'Kendaraan',
        'bbm_pengambilan_user_id' => 'User',
        'bbm_pengambilan_tanggal' => 'Tanggal',
        'bbm_pengambilan_status' => 'Status',
    ];

    public static $sortColumns = [
        'bbm_pengambilan_tanggal',
        'bbm_pengambilan_liter',
        'bbm_pengambilan_status',
    ];

    protected function casts(): array
    {
        return [
            'bbm_pengambilan_tanggal' => 'date',
            'bbm_pengambilan_liter' => 'float',
            'bbm_pengambilan_struk_diterima' => 'boolean',
            'bbm_pengambilan_verified_at' => 'datetime',
        ];
    }

    public static function field_name(): string
    {
        return 'bbm_pengambilan_keterangan';
    }

    public function rules(): array
    {
        return [
            'bbm_pengambilan_kendaraan_id' => 'required|exists:bbm_kendaraan,bbm_kendaraan_id',
            'bbm_pengambilan_user_id' => 'nullable|exists:users,id',
            'bbm_pengambilan_tanggal' => 'required|date',
            'bbm_pengambilan_liter' => 'required|numeric|min:0.01',
            'bbm_pengambilan_keterangan' => 'nullable|string|max:1000',
            'bbm_pengambilan_struk' => 'nullable|string|max:255',
            'bbm_pengambilan_status' => 'nullable|string|in:'.implode(',', BbmVerifikasiStatusEnum::getValues()),
            'bbm_pengambilan_catatan' => 'nullable|string|max:2000',
        ];
    }

    public function hasKendaraan()
    {
        return $this->belongsTo(BbmKendaraan::class, 'bbm_pengambilan_kendaraan_id', 'bbm_kendaraan_id');
    }

    public function hasUser()
    {
        return $this->belongsTo(User::class, 'bbm_pengambilan_user_id', 'id');
    }

    public function hasVerifier()
    {
        return $this->belongsTo(User::class, 'bbm_pengambilan_verified_by', 'id');
    }

    public function getStrukUrlAttribute(): string
    {
        return fileUrl($this->bbm_pengambilan_struk);
    }

    public function getStatusLabelAttribute(): string
    {
        return BbmVerifikasiStatusEnum::getDescription($this->bbm_pengambilan_status) ?: '-';
    }

    /** Filter cepat per bulan YYYY-MM. */
    public function scopeBulan($query, string $bulan)
    {
        return $query->whereRaw("DATE_FORMAT(bbm_pengambilan_tanggal, '%Y-%m') = ?", [$bulan]);
    }
}
