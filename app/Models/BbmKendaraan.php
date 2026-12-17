<?php

namespace App\Models;

use App\Enums\Bbm\BbmJenisEnum;

class BbmKendaraan extends BaseModel
{
    protected $table = 'bbm_kendaraan';

    protected $primaryKey = 'bbm_kendaraan_id';

    protected $fillable = [
        'bbm_kendaraan_plat',
        'bbm_kendaraan_user_id',
        'bbm_kendaraan_nama',
        'bbm_kendaraan_status',
        'bbm_kendaraan_jenis',
        'bbm_kendaraan_type',
        'bbm_kendaraan_jatah',
        'bbm_kendaraan_unlimited',
        'bbm_kendaraan_keterangan',
    ];

    public static $filterColumns = [
        'bbm_kendaraan_plat' => 'No Plat',
        'bbm_kendaraan_user_id' => 'User',
        'bbm_kendaraan_status' => 'Sewa / COP',
        'bbm_kendaraan_jenis' => 'Jenis',
        'bbm_kendaraan_type' => 'Type',
    ];

    public static $sortColumns = [
        'bbm_kendaraan_plat',
        'bbm_kendaraan_status',
        'bbm_kendaraan_jenis',
        'bbm_kendaraan_type',
        'bbm_kendaraan_jatah',
    ];

    protected function casts(): array
    {
        return [
            'bbm_kendaraan_jatah' => 'integer',
            'bbm_kendaraan_unlimited' => 'boolean',
        ];
    }

    public static function field_name(): string
    {
        return 'bbm_kendaraan_plat';
    }

    /** Jatah default per kendaraan (bukan per orang). */
    public static function jatahDefault(string $jenis): int
    {
        return $jenis === BbmJenisEnum::MOTOR ? 60 : 100;
    }

    public function rules(): array
    {
        return [
            'bbm_kendaraan_plat' => 'required|string|max:30',
            'bbm_kendaraan_user_id' => 'nullable|exists:users,id',
            'bbm_kendaraan_nama' => 'nullable|string|max:150',
            'bbm_kendaraan_status' => 'nullable|string|max:20',
            'bbm_kendaraan_jenis' => 'required|string|in:'.implode(',', BbmJenisEnum::getValues()),
            'bbm_kendaraan_type' => 'nullable|string|max:50',
            'bbm_kendaraan_jatah' => 'required|integer|min:0',
            'bbm_kendaraan_unlimited' => 'nullable|boolean',
            'bbm_kendaraan_keterangan' => 'nullable|string|max:255',
        ];
    }

    public function hasUser()
    {
        return $this->belongsTo(User::class, 'bbm_kendaraan_user_id', 'id');
    }

    public function hasPengambilan()
    {
        return $this->hasMany(BbmPengambilan::class, 'bbm_pengambilan_kendaraan_id', 'bbm_kendaraan_id');
    }

    /** Nama user bila sudah dipetakan, selain itu nama dari daftar sumber. */
    public function getNamaTampilAttribute(): string
    {
        return $this->hasUser?->name ?: ($this->bbm_kendaraan_nama ?: '-');
    }

    /** Null = unlimited (tanpa batas jatah). */
    public function getJatahBulananAttribute(): ?int
    {
        if ($this->bbm_kendaraan_unlimited) {
            return null;
        }

        return (int) ($this->bbm_kendaraan_jatah ?: static::jatahDefault($this->bbm_kendaraan_jenis));
    }

    public function getJatahLabelAttribute(): string
    {
        return $this->bbm_kendaraan_unlimited
            ? 'Unlimited'
            : ($this->jatah_bulanan ?? 0).' liter';
    }

    /** Total liter terpakai pada bulan YYYY-MM. */
    public function terpakaiBulan(string $bulan): float
    {
        return (float) $this->hasPengambilan()
            ->whereRaw("DATE_FORMAT(bbm_pengambilan_tanggal, '%Y-%m') = ?", [$bulan])
            ->sum('bbm_pengambilan_liter');
    }

    /** Sisa jatah bulan itu. Null = unlimited (tetap dipantau pemakaiannya). */
    public function sisaBulan(string $bulan): ?float
    {
        if ($this->bbm_kendaraan_unlimited) {
            return null;
        }

        return max(0, $this->jatah_bulanan - $this->terpakaiBulan($bulan));
    }
}
